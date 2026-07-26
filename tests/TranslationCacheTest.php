<?php

use PHPUnit\Framework\TestCase;

/**
 * Test di Speed Up - Translation Cache.
 *
 * Il plugin si sostituisce al caricatore di traduzioni di WordPress: se sbaglia,
 * il sito perde le traduzioni invece di rallentare. I test coprono il percorso
 * cache miss / cache hit / cache scaduta, i due rami di uscita anticipata e la
 * scrittura in $l10n, che e' cio' che rende effettive le traduzioni.
 */
class TranslationCacheTest extends TestCase {

    /** @var string percorso di un .mo finto su filesystem */
    private $mofile;

    protected function setUp(): void {
        parent::setUp();

        $GLOBALS['speedup_transients'] = array();
        $GLOBALS['l10n'] = array();
        MO::reset();

        // Serve un file vero: il plugin chiama is_readable() e filemtime().
        $this->mofile = tempnam(sys_get_temp_dir(), 'speedup-mo');
        file_put_contents($this->mofile, 'contenuto finto');

        $this->resetPluginCounters();
    }

    protected function tearDown(): void {
        if ($this->mofile && file_exists($this->mofile)) {
            unlink($this->mofile);
        }
        parent::tearDown();
    }

    /** I contatori sono privati e si accumulano fra i test: si azzerano qui. */
    private function resetPluginCounters() {
        $plugin = SpeedUp_Translation::get_instance();
        $ref    = new ReflectionClass($plugin);
        foreach (array('mo_cached_num', 'mo_files_num') as $name) {
            $prop = $ref->getProperty($name);
            $prop->setAccessible(true);
            $prop->setValue($plugin, 0);
        }
    }

    private function load($override = false, $domain = 'un-tema') {
        return SpeedUp_Translation::get_instance()->cache_textdomain($override, $domain, $this->mofile);
    }

    // -----------------------------------------------------------------------
    // Struttura
    // -----------------------------------------------------------------------

    public function test_get_instance_restituisce_sempre_la_stessa_istanza() {
        $this->assertSame(
            SpeedUp_Translation::get_instance(),
            SpeedUp_Translation::get_instance()
        );
    }

    public function test_si_aggancia_a_override_load_textdomain() {
        $filters = array_column($GLOBALS['speedup_registered_at_load']['add_filter'], 0);

        $this->assertContains('override_load_textdomain', $filters);
    }

    // -----------------------------------------------------------------------
    // Uscite anticipate
    // -----------------------------------------------------------------------

    /**
     * Se un altro plugin ha gia' dichiarato di aver caricato il dominio, questo
     * deve tirarsi indietro: sovrascrivere $l10n cancellerebbe il suo lavoro.
     * E' la correzione introdotta nella 1.0.18.
     */
    public function test_si_tira_indietro_se_un_altro_ha_gia_caricato_il_dominio() {
        $this->assertTrue($this->load(true));
        $this->assertSame(0, MO::$import_count, 'Non deve nemmeno leggere il file.');
        $this->assertSame(array(), $GLOBALS['l10n']);
    }

    public function test_restituisce_false_se_il_file_mo_non_e_leggibile() {
        $plugin = SpeedUp_Translation::get_instance();

        $this->assertFalse(
            $plugin->cache_textdomain(false, 'un-tema', '/percorso/che/non/esiste.mo')
        );
    }

    public function test_restituisce_false_se_l_import_del_mo_fallisce() {
        MO::$import_succeeds = false;

        $this->assertFalse($this->load());
        $this->assertSame(array(), $GLOBALS['speedup_transients'], 'Non deve mettere in cache un import fallito.');
    }

    // -----------------------------------------------------------------------
    // Cache
    // -----------------------------------------------------------------------

    public function test_al_primo_caricamento_legge_il_file_e_riempie_la_cache() {
        $this->assertTrue($this->load());

        $this->assertSame(1, MO::$import_count);
        $this->assertCount(1, $GLOBALS['speedup_transients']);

        $cached = array_values($GLOBALS['speedup_transients'])[0];
        $this->assertArrayHasKey('mtime', $cached);
        $this->assertArrayHasKey('entries', $cached);
        $this->assertArrayHasKey('headers', $cached);
    }

    public function test_al_secondo_caricamento_usa_la_cache_e_non_rilegge_il_file() {
        $this->load();
        $this->assertSame(1, MO::$import_count);

        $this->load();

        $this->assertSame(1, MO::$import_count, 'Il secondo caricamento deve venire dalla cache.');
    }

    /**
     * Se il .mo viene aggiornato, la cache va ignorata: e' il caso di chi
     * ricarica le traduzioni dopo averle modificate.
     */
    public function test_rilegge_il_file_se_e_piu_recente_della_cache() {
        $this->load();
        $this->assertSame(1, MO::$import_count);

        // Cache con mtime nel passato: il file risulta piu' recente.
        foreach ($GLOBALS['speedup_transients'] as $key => $value) {
            $value['mtime'] = filemtime($this->mofile) - 3600;
            $GLOBALS['speedup_transients'][$key] = $value;
        }

        $this->load();

        $this->assertSame(2, MO::$import_count);
    }

    public function test_domini_diversi_usano_chiavi_di_cache_diverse() {
        $this->load(false, 'tema-uno');
        $this->load(false, 'tema-due');

        $this->assertCount(2, $GLOBALS['speedup_transients']);
    }

    // -----------------------------------------------------------------------
    // Effetto finale: le traduzioni devono finire in $l10n
    // -----------------------------------------------------------------------

    public function test_popola_l10n_con_il_dominio_caricato() {
        $this->load(false, 'mio-tema');

        $this->assertArrayHasKey('mio-tema', $GLOBALS['l10n']);
        $this->assertInstanceOf('MO', $GLOBALS['l10n']['mio-tema']);
        $this->assertSame('hello', $GLOBALS['l10n']['mio-tema']->entries['ciao']);
    }

    /**
     * Se il dominio era gia' popolato, le voci esistenti non vanno perse:
     * e' il caso dei plugin che caricano traduzioni parziali.
     */
    public function test_unisce_le_voci_gia_presenti_nel_dominio() {
        $esistente          = new MO();
        $esistente->entries = array('arrivederci' => 'goodbye');
        $GLOBALS['l10n']['mio-tema'] = $esistente;

        $this->load(false, 'mio-tema');

        $entries = $GLOBALS['l10n']['mio-tema']->entries;
        $this->assertSame('goodbye', $entries['arrivederci'], 'Le voci preesistenti vanno conservate.');
        $this->assertSame('hello', $entries['ciao'], 'E quelle nuove aggiunte.');
    }

    // -----------------------------------------------------------------------
    // Statistiche
    // -----------------------------------------------------------------------

    public function test_non_stampa_statistiche_se_non_ha_caricato_nulla() {
        $plugin = SpeedUp_Translation::get_instance();

        ob_start();
        $plugin->print_stats();

        $this->assertSame('', (string) ob_get_clean());
    }

    public function test_stampa_quante_traduzioni_arrivano_dalla_cache() {
        $this->load();   // cache miss: 1 file, 0 dalla cache
        $this->load();   // cache hit:  2 file, 1 dalla cache

        $plugin = SpeedUp_Translation::get_instance();
        ob_start();
        $plugin->print_stats();
        $out = (string) ob_get_clean();

        $this->assertStringContainsString('has cached 1 of 2 translation files', $out);
        $this->assertStringStartsWith('<!--', $out);
    }
    // -----------------------------------------------------------------------
    // Avviso di deprecazione
    // -----------------------------------------------------------------------

    private function noticeOutput() {
        ob_start();
        SpeedUp_Translation::get_instance()->deprecation_notice();
        return (string) ob_get_clean();
    }

    public function test_l_avviso_dice_che_il_plugin_non_serve_piu() {
        $messaggio = SpeedUp_Translation::deprecation_message();

        $this->assertStringContainsString('notice notice-warning', $messaggio);
        $this->assertStringContainsString('no longer needed', $messaggio);
    }

    /**
     * Non richiudibile di proposito: un avviso che si puo' chiudere viene
     * dimenticato, e il punto e' che il plugin non ha piu' ragione di girare.
     */
    public function test_l_avviso_non_e_richiudibile() {
        $this->assertStringNotContainsString('is-dismissible', SpeedUp_Translation::deprecation_message());
    }

    /**
     * @dataProvider schermateInCuiSiVede
     */
    public function test_si_vede_dove_e_azionabile($schermata) {
        $GLOBALS['speedup_screen_id'] = $schermata;
        $GLOBALS['speedup_can_manage'] = true;

        $this->assertNotSame('', $this->noticeOutput(), "Doveva comparire su: $schermata");
    }

    public function schermateInCuiSiVede() {
        return array(
            'bacheca'         => array('dashboard'),
            'bacheca di rete' => array('dashboard-network'),
            'plugin'          => array('plugins'),
            'plugin di rete'  => array('plugins-network'),
        );
    }

    /**
     * Un avviso non richiudibile su ogni schermata sarebbe fastidioso invece
     * che informativo.
     */
    public function test_non_si_vede_altrove() {
        $GLOBALS['speedup_screen_id'] = 'post';
        $GLOBALS['speedup_can_manage'] = true;

        $this->assertSame('', $this->noticeOutput());
    }

    public function test_non_si_vede_a_chi_non_puo_disattivare_plugin() {
        $GLOBALS['speedup_screen_id'] = 'plugins';
        $GLOBALS['speedup_can_manage'] = false;

        $this->assertSame('', $this->noticeOutput());
    }

    public function test_regge_l_assenza_di_una_schermata() {
        $GLOBALS['speedup_screen_id'] = null;
        $GLOBALS['speedup_can_manage'] = true;

        $this->assertSame('', $this->noticeOutput());
    }
}

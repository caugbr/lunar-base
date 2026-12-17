<?php

if (! function_exists('adminSkins')) {
    /**
     * Retorna os nomes das skins disponíveis para o painel admin,
     * incluindo 'default' (que carrega o css/admin/vars.css).
     *
     * @param bool $forSelect Se true, retorna ['slug' => 'Label'] para uso em selects
     * @return array<int|string, string>
     */
    function adminSkins(bool $forSelect = false): array
    {
        static $skins = null;

        if ($skins === null) {
            $skins = [];

            if (is_file(public_path('css/admin/vars.css'))) {
                $skins[] = 'default';
            }

            $files = glob(public_path('css/admin/skins/vars-*.css')) ?: [];
            $found = [];

            foreach ($files as $file) {
                if (preg_match('/^vars-(.+)\.css$/i', basename($file), $matches)) {
                    $name = strtolower($matches[1]);
                    if ($name !== '' && $name !== 'default') {
                        $found[] = $name;
                    }
                }
            }

            sort($found);
            $skins = array_values(array_unique(array_merge($skins, $found)));

            if (empty($skins)) {
                $skins = ['default'];
            }
        }

        if ($forSelect) {
            $options = [];
            foreach ($skins as $skin) {
                $options[$skin] = $skin === 'default'
                    ? 'Padrão (Default)'
                    : ucwords(str_replace(['-', '_'], ' ', $skin));
            }

            return $options;
        }

        return $skins;
    }
}

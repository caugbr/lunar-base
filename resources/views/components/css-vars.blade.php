@php
    $skin = setting('navigation.admin_skin');
    $varsFile = ($skin && $skin !== 'default' && in_array($skin, adminSkins(), true))
        ? "css/admin/skins/vars-{$skin}.css"
        : 'css/admin/vars.css';
    $version = filemtime(public_path($varsFile));
@endphp
<link rel="stylesheet" href="{{ asset($varsFile) }}?v={{ $version }}">

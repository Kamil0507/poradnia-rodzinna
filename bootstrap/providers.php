<?php

use App\Cms\CmsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;

return [
    CmsServiceProvider::class,
    AppServiceProvider::class,
    AdminPanelProvider::class,
];

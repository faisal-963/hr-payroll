<?php

namespace App\Enums;

/** Where somebody works, which decides what a day without fingerprints means: an absence only for people on site. */
enum WorkMode: string
{
    case OnSite = 'on_site';
    case Hybrid = 'hybrid';
    case Remote = 'remote';
}

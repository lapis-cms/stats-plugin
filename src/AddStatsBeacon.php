<?php

declare(strict_types=1);

namespace Lapis\Stats;

use Lapis\Auth\Auth;
use Lapis\Events\PageRendered;
use Tempest\EventBus\EventHandler;

/**
 * Puts the counting script on every page a visitor sees (editors are not
 * counted). It sends the path and the referring site once the page has
 * loaded, and nothing for browsers driven by a program.
 */
final readonly class AddStatsBeacon
{
    /** The counting script: sendBeacon with the path and the referring host, once the page has loaded. */
    public const string SCRIPT =
        '<script>addEventListener("load",()=>{if(navigator.webdriver)return;let r="";try{const u=new URL(document.referrer);if(u.host!==location.host)r=u.host}catch{}'
            . 'navigator.sendBeacon("/'
            . StatsPlugin::PREFIX
            . '/hit",new Blob([JSON.stringify({p:location.pathname,r})],{type:"application/json"}))})</script>';

    /** Who is signed in: editors are not counted. */
    public function __construct(
        private Auth $auth,
    ) {}

    /** Adds the script before the page's </body>, for visitors only. */
    #[EventHandler]
    public function __invoke(PageRendered $event): void
    {
        $editor = $this->auth->check();

        if ($editor) {
            return;
        }

        $event->addToBody(self::SCRIPT);
    }
}

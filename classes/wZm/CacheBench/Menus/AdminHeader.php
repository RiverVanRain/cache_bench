<?php

namespace wZm\CacheBench\Menus;

/**
 * Event callbacks for menus
 *
 * @since 5.0
 */
class AdminHeader
{
    /**
     * Register item to menu
     *
     * @param \Elgg\Event $event 'register', 'menu:admin_header'
     *
     * @return void|\Elgg\Menu\MenuItems
     */
    public function __invoke(\Elgg\Event $event): ?\Elgg\Menu\MenuItems
    {
        if (!elgg_is_admin_logged_in()) {
            return null;
        }

        $return = $event->getValue();

        $return[] = \ElggMenuItem::factory([
            'name' => 'cache_bench',
            'text' => elgg_echo('admin:server:cache_bench'),
            'href' => elgg_normalize_url('admin/server/cache_bench'),
            'priority' => 500,
        ]);

        return $return;
    }
}

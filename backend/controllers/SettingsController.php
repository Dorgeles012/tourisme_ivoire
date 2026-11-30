<?php
declare(strict_types=1);

class SettingsController
{
    private SettingRepository $repo;
    public function __construct() { $this->repo = new SettingRepository(); }

    public function index(array $params = []): void
    {
        $group = query_param('group');
        if ($group) {
            $items = $this->repo->getByGroup($group);
        } else {
            $result = $this->repo->findAll();
            $items = $result;
        }
        success_response($items);
    }

    public function update(array $params = []): void
    {
        $data = request_body();
        if (empty($data['settings']) || !is_array($data['settings'])) {
            error_response('Paramètres requis.', 400);
        }
        foreach ($data['settings'] as $setting) {
            if (isset($setting['key'], $setting['value'])) {
                $this->repo->setValue($setting['key'], $setting['value'], $setting['type'] ?? 'string');
            }
        }
        $logRepo = new ActivityLogRepository();
        $logRepo->log(App\Middlewares\AuthMiddleware::id() ?? 0, 'update', 'settings', null);
        success_response(null, 'Paramètres mis à jour.');
    }

    public function publicSettings(array $params = []): void
    {
        $publicKeys = ['site_name', 'site_description', 'contact_email', 'contact_phone', 'social_facebook', 'social_twitter', 'social_instagram'];
        $settings = [];
        foreach ($publicKeys as $key) {
            $settings[$key] = $this->repo->getValue($key, '');
        }
        success_response($settings);
    }
}

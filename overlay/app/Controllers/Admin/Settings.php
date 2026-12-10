<?php

namespace App\Controllers\Admin;

use App\Libraries\Dialect;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Settings extends AdminBase
{
    public function index(): string
    {
        helper('ui');

        return view('admin/settings/index', ['title' => 'Website Settings']);
    }

    public function save(): ResponseInterface
    {
        if (! $this->validate(['site_name' => 'required|min_length[2]|max_length[60]', 'tagline' => 'permit_empty|max_length[160]', 'contact_email' => 'permit_empty|valid_email|max_length[190]',
            'footer_text' => 'permit_empty|max_length[200]', 'donation_amounts' => 'required|max_length[100]', 'donate_manual_text' => 'permit_empty|max_length[1500]',
            'donate_paybill' => 'permit_empty|regex_match[/^\d{5,7}$/]', 'donate_till' => 'permit_empty|regex_match[/^\d{5,7}$/]',
            'donate_paybill_account' => 'permit_empty|max_length[30]|regex_match[/^[A-Za-z0-9 ._-]*$/]', 'donate_business_name' => 'permit_empty|max_length[60]'],
            ['donate_paybill' => ['regex_match' => 'Enter the 5 to 7 digit Paybill number.'], 'donate_till' => ['regex_match' => 'Enter the 5 to 7 digit Till number.'], 'donate_paybill_account' => ['regex_match' => 'Use letters, numbers, spaces, dots, dashes or underscores.']])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        $amounts = array_values(array_unique(array_map('intval', array_filter(array_map('trim', explode(',', (string) $this->request->getPost('donation_amounts'))), 'strlen'))));
        if (! $amounts || count($amounts) > 8 || min($amounts) < 10 || max($amounts) > 1000000) {
            return $this->done(false, 'Please fix the highlighted fields.', null, ['donation_amounts' => 'Enter 1 to 8 amounts between 10 and 1,000,000, separated by commas.'], 422);
        }
        sort($amounts);
        $values = ['site_name' => trim($this->request->getPost('site_name')), 'tagline' => trim((string) $this->request->getPost('tagline')), 'contact_email' => trim((string) $this->request->getPost('contact_email')),
            'footer_text' => trim((string) $this->request->getPost('footer_text')), 'donation_amounts' => $amounts, 'allow_registration' => $this->request->getPost('allow_registration') === '1',
            'donations_enabled' => $this->request->getPost('donations_enabled') === '1', 'donate_mpesa_enabled' => $this->request->getPost('donate_mpesa_enabled') === '1',
            'donate_manual_enabled' => $this->request->getPost('donate_manual_enabled') === '1', 'donate_manual_text' => trim((string) $this->request->getPost('donate_manual_text')),
            'donate_paybill' => trim((string) $this->request->getPost('donate_paybill')), 'donate_paybill_account' => trim((string) $this->request->getPost('donate_paybill_account')),
            'donate_till' => trim((string) $this->request->getPost('donate_till')), 'donate_business_name' => trim((string) $this->request->getPost('donate_business_name'))];
        $db = Database::connect();
        $db->transStart();
        foreach ($values as $k => $v) {
            $db->query(Dialect::upsert('website_settings', ['setting_key', 'setting_value'], ['setting_key'], ['setting_value']), [$k, json_encode($v)]);
        }
        $db->transComplete();
        $this->log('admin.settings.updated', 'settings');

        return $this->done(true, 'Settings saved.', '/admin/settings');
    }
}

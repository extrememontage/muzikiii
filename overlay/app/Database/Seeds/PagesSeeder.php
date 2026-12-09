<?php

namespace App\Database\Seeds;

use App\Libraries\Dialect;
use CodeIgniter\Database\Seeder;

class PagesSeeder extends Seeder
{
    public function run(): void
    {
        helper(['uuid', 'url']);
        $pages = [
            'about'   => ['About', "Mziki Library is a free digital home for hymns, gospel, worship and choir music.\n\nRead lyrics in a printed-booklet style, download lyrics PDFs, sheet music and chord sheets, and share your own songs with the community.\n\nThe library is supported by donations from people who love music."],
            'terms'   => ['Terms of Use', "By using this site you agree to use content for personal, worship, educational and non-commercial purposes unless the rights holder allows otherwise.\n\nContributors must only upload material they own or are authorised to share. Material that infringes copyright will be removed.\n\nAccounts may be suspended for abuse of the service."],
            'privacy' => ['Privacy Policy', "We store your name, email and the activity needed to run your account (favourites, uploads, downloads).\n\nDownload statistics keep only a hashed network address. We never sell personal data.\n\nTo delete your account or data, contact us using the address in the footer."],
        ];
        foreach ($pages as $slug => [$title, $body]) {
            $this->db->query(Dialect::insertIgnore('pages', ['id', 'slug', 'title', 'body'], ['slug']), [uuid_v4(), $slug, $title, $body]);
        }
    }
}

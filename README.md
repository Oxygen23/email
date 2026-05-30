# Simple PHP + Gmail email system (Beginner)

Maelekezo ya haraka kwa Kiswahili:

- Tengenza database: fungua terminal na endesha:

```bash
mysql -u root -p < email.sql
```

- Wewe lazima uweke `config.php` na kubadili `DB_USER`, `DB_PASS`, `GMAIL_USER`, na `GMAIL_APP_PASSWORD` (tumia App Password ikiwa una 2FA).
- Kuhifadhi/kuanzisha DB, angalia `email.sql` na urekebishe `DB_USER`/`DB_PASS` kwenye `config.php`.
- Ili kutuma na kupokea barua kwa kutumia kivinjari moja, fungua [view.php](view.php) kwenye browser yako.
- `fetch.php` iko kwa testing lakini si lazima uiendeshe kwa mkono; `view.php` inapata barua moja kwa moja kila unapofungua ukurasa.

Vidokezo muhimu:
- Kwenye Gmail: ingia kwenye account yako > Manage your Google Account > Security > App passwords (tumia App Password kwa SMTP/IMAP). Pia washa IMAP kwenye Gmail settings (Forwarding and POP/IMAP).
- Kwenye PHP, hakikisha `imap` extension imewezeshwa (`extension=imap` katika `php.ini`) na `openssl` pia imewezeshwa kwa SMTP.
- Ikiwa `imap` haijawezeshwa, sehemu ya inbox haitapakia, lakini unaweza bado tumia fomu ya kutuma barua.
- Hii ni mfumo wa mwanzo wa kujifunzia. Kwa uzalishaji, tumia OAuth2 au huduma maalumu za barua kwa usalama zaidi.

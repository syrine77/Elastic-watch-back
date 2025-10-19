php artisan system:migrate
composer run-script post-publish-passport
php artisan passport:install
php artisan export:table

================== before those steps added each tenant data ( name , domain, database ) data to the tenants table and create all tenants databases manually ==============

php artisan tenants:migrate
php artisan tenants:seeder

For mobile app testing :
i need to disable the tenent first and use the local ip as host:

-   comment 'TenantsMiddleware' in kernel
-   comment 'tenents' in RouteServiceProvider
-   change the database name to 'dev' in .env

@echo off
REM Run this ONCE from inside C:\xampp\htdocs\bella_vista_hotel\ (double-click).
mkdir config database includes api user admin 2>nul
mkdir assets\css assets\js 2>nul
mkdir assets\images\logo assets\images\hero assets\images\hotel-gallery assets\images\rooms 2>nul
mkdir assets\images\facilities assets\images\events assets\images\team assets\images\icons 2>nul
mkdir uploads\profiles uploads\payment-proofs uploads\gallery uploads\room-images 2>nul
mkdir uploads\ticket-attachments uploads\event-images 2>nul

for %%f in (index.php login.php register.php logout.php .htaccess README.md) do if not exist %%f type nul > %%f
for %%f in (database.php config.php constants.php) do if not exist config\%%f type nul > config\%%f
for %%f in (style landing auth user-dashboard admin-dashboard booking responsive) do if not exist assets\css\%%f.css type nul > assets\css\%%f.css
for %%f in (main animations chatbot booking stay-builder ticketing validation) do if not exist assets\js\%%f.js type nul > assets\js\%%f.js
for %%f in (header footer navbar sidebar auth_check user_auth_check admin_auth_check chatbot_widget notifications) do if not exist includes\%%f.php type nul > includes\%%f.php
for %%f in (index dashboard profile booking my-bookings booking-details stay-builder payments notifications tickets create-ticket ticket-details reviews) do if not exist user\%%f.php type nul > user\%%f.php
for %%f in (index dashboard reservations reservation-details room-management room-categories facilities availability payments payment-verification gallery-management users tickets ticket-details reviews chatbot-management reports settings activity-logs) do if not exist admin\%%f.php type nul > admin\%%f.php
for %%f in (check-availability calculate-booking create-booking booking-status chatbot-response create-ticket notifications) do if not exist api\%%f.php type nul > api\%%f.php

REM Security: uploaded files can never run PHP; payment proofs are never directly downloadable
> uploads\.htaccess echo php_flag engine off
> uploads\payment-proofs\.htaccess echo Require all denied
> uploads\ticket-attachments\.htaccess echo Require all denied
echo.
echo Folder structure created. Put your photos in assets\images\ as described.
pause

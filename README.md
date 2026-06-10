# Laravel Technical Assessment -- CSV to Shopify Product Import System

## Overview

This project is a Laravel 12 application that allows users to:

-   Upload CSV files containing product data
-   Process CSV files asynchronously using Laravel Queues
-   Import products into Shopify using the Shopify API (GraphQL
    preferred)
-   Track product import status in real time
-   View upload history and error logs through a dashboard

------------------------------------------------------------------------

# Features

## 1. CSV Upload

-   Upload CSV files through a responsive web interface
-   Client-side validation for:
    -   File type (.csv)
    -   File size limits
-   Upload success/failure notifications

## 2. Background Processing

-   CSV files are processed asynchronously using Laravel Jobs and Queues
-   Large files do not block the user interface
-   Automatic validation and error handling

## 3. Shopify Integration

-   Map CSV columns to Shopify product fields
-   Create new products in Shopify
-   Update products if they already exist
-   GraphQL-based Shopify integration

## 4. Import Dashboard

Track:

-   Upload history
-   Product processing status
    -   Pending
    -   Processing
    -   Successful
    -   Failed
-   Error messages
-   Import statistics

## 5. Logging

-   Import activity logging
-   Error logging
-   Dashboard log viewer
-   Notification support for critical failures

------------------------------------------------------------------------

# Technology Stack

-   Laravel 12
-   PHP 8.3+
-   MySQL
-   Laravel Queue
-   Shopify GraphQL API
-   Blade / Vue / React (depending on implementation)
-   Bootstrap / Tailwind CSS

------------------------------------------------------------------------

# Database Structure

## uploads

Stores uploaded CSV files.

  Column       Description
  ------------ --------------------
  id           Primary key
  filename     Uploaded file name
  path         File location
  status       Upload status
  created_at   Timestamp

## products

Stores imported products.

  Column       Description
  ------------ --------------------
  id           Primary key
  upload_id    Related upload
  title        Product title
  sku          Product SKU
  shopify_id   Shopify product ID
  status       Import status

## import_logs

Stores import history and errors.

  Column       Description
  ------------ -----------------
  id           Primary key
  product_id   Related product
  status       Success/Failure
  message      Log message

------------------------------------------------------------------------

# Project Setup

## Step 1 -- Clone Repository

``` bash
git clone https://github.com/your-username/shopify-import-system.git
cd shopify-import-system
```

## Step 2 -- Install Dependencies

``` bash
composer install
npm install
```

## Step 3 -- Configure Environment

Create environment file:

``` bash
cp .env.example .env
```

Generate application key:

``` bash
php artisan key:generate
```

------------------------------------------------------------------------

## Step 4 -- Configure Database

Update `.env`:

``` env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shopify_import
DB_USERNAME=root
DB_PASSWORD=secret
```

------------------------------------------------------------------------

## Step 5 -- Configure Shopify Credentials

Add the following to `.env`:

``` env
SHOPIFY_STORE=my-store.myshopify.com
SHOPIFY_ACCESS_TOKEN=your-access-token
SHOPIFY_API_VERSION=2025-01
```

------------------------------------------------------------------------

## Step 6 -- Run Migrations

``` bash
php artisan migrate
```

------------------------------------------------------------------------

## Step 7 -- Configure Queue

Update `.env`:

``` env
QUEUE_CONNECTION=database
```

Create queue tables:

``` bash
php artisan queue:table
php artisan migrate
```

Run queue worker:

``` bash
php artisan queue:work
```

------------------------------------------------------------------------

## Step 8 -- Build Frontend Assets

``` bash
npm run build
```

For development:

``` bash
npm run dev
```

------------------------------------------------------------------------

## Step 9 -- Start Application

``` bash
php artisan serve
```

Application URL:

``` text
http://127.0.0.1:8000
```

------------------------------------------------------------------------

# CSV Format Example

``` csv
title,description,price,sku,inventory
T-Shirt,Cotton T-Shirt,29.99,TSHIRT001,100
Shoes,Running Shoes,89.99,SHOE001,50
```

------------------------------------------------------------------------

# Queue Workflow

1.  User uploads CSV
2.  Upload record created
3.  Import job dispatched
4.  Queue worker processes file
5.  Product validation performed
6.  Shopify GraphQL mutation executed
7.  Status updated
8.  Dashboard refreshed

------------------------------------------------------------------------

# Testing

Run PHPUnit tests:

``` bash
php artisan test
```

Or:

``` bash
vendor/bin/phpunit
```

------------------------------------------------------------------------

# Assumptions & Design Decisions

-   Shopify GraphQL API is preferred over REST API.
-   Queue processing is mandatory for scalability.
-   Product SKU is used to determine whether a product should be created
    or updated.
-   Failed imports do not stop processing of remaining records.
-   All import events are logged for auditing purposes.

------------------------------------------------------------------------

# Future Improvements

-   Real-time dashboard updates using Laravel Reverb/WebSockets
-   CSV template download
-   Retry failed imports
-   Bulk Shopify updates
-   Email notifications
-   Multi-store Shopify support

------------------------------------------------------------------------

# Submission Checklist

-   [ ] Source code pushed to GitHub
-   [ ] README completed
-   [ ] Database migrations included
-   [ ] Queue implementation completed
-   [ ] Shopify integration completed
-   [ ] Test cases added

------------------------------------------------------------------------

## Author

Laravel Technical Assessment Submission

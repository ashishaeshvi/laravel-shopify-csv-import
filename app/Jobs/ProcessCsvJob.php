<?php

namespace App\Jobs;

use App\Models\Upload;
use App\Models\Product;
use App\Models\ImportLog;
use App\Services\ShopifyService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;


use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Exception;

class ProcessCsvJob implements ShouldQueue
{
    use Queueable;

    protected $uploadId;

    public function __construct($uploadId)
    {
        $this->uploadId = $uploadId;
    }




    public function handle(): void
    {
        $upload = Upload::find($this->uploadId);

        if (!$upload) {
            return;
        }

        $upload->update([
            'status' => 'processing'
        ]);

       
        ImportLog::create([
            'upload_id' => $upload->id,
            'type'      => 'info',
            'message'   => "Started processing CSV batch import for upload ID: {$this->uploadId}."
        ]);

        $filePath = storage_path('app/private/' . $upload->file_path);

        if (!file_exists($filePath)) {
            $upload->update([
                'status' => 'failed'
            ]);

            ImportLog::create([
                'upload_id' => $upload->id,
                'type'      => 'error',
                'message'   => "File not found at path: {$filePath}"
            ]);
            return;
        }

        $shopify = new ShopifyService();

        if (($csv = fopen($filePath, 'r')) === false) {
            $upload->update(['status' => 'failed']);

            ImportLog::create([
                'upload_id' => $upload->id,
                'type'      => 'error',
                'message'   => "Unable to open or read the CSV file at path: {$filePath}"
            ]);
            return;
        }

        $headers = fgetcsv($csv);
        $totalRows = 0;
        $hasErrors = false;

        try {
            while (($row = fgetcsv($csv)) !== false) {
                $totalRows++;

                if (count($headers) !== count($row)) {
                    ImportLog::create([
                        'upload_id' => $upload->id,
                        'type'      => 'error',
                        'message'   => "Invalid CSV row length at line {$totalRows}. Skipping row."
                    ]);
                    $hasErrors = true;
                    continue;
                }

                $record = array_combine($headers, $row);

                DB::beginTransaction();

                try {
                   
                    $product = Product::updateOrCreate(
                        [
                            'variant_sku' => $record['Variant SKU'] ?? null
                        ],
                        [
                            'upload_id'                   => $upload->id,
                            'handle'                      => $record['Handle'] ?? null,
                            'title'                       => $record['Title'] ?? null,
                            'body_html'                   => $record['Body HTML'] ?? null,
                            'vendor'                      => $record['Vendor'] ?? null,
                            'product_type'                => $record['Product Type'] ?? null,
                            'tags'                        => $record['Tags'] ?? null,
                            'published'                   => filter_var($record['Published'] ?? false, FILTER_VALIDATE_BOOLEAN),
                            'variant_price'               => $record['Variant Price'] ?? 0,
                            'variant_compare_at_price'    => $record['Variant Compare At Price'] ?? null,
                            'variant_requires_shipping'   => filter_var($record['Variant Requires Shipping'] ?? true, FILTER_VALIDATE_BOOLEAN),
                            'variant_taxable'             => filter_var($record['Variant Taxable'] ?? true, FILTER_VALIDATE_BOOLEAN),
                            'variant_inventory_tracker'   => $record['Variant Inventory Tracker'] ?? null,
                            'variant_inventory_qty'       => (int)($record['Variant Inventory Qty'] ?? 0),
                            'variant_inventory_policy'    => $record['Variant Inventory Policy'] ?? null,
                            'variant_fulfillment_service' => $record['Variant Fulfillment Service'] ?? null,
                            'variant_weight'              => $record['Variant Weight'] ?? null,
                            'variant_weight_unit'         => $record['Variant Weight Unit'] ?? null,
                            'image_src'                   => $record['Image Src'] ?? null,
                            'image_position'              => $record['Image Position'] ?? null,
                            'image_alt_text'              => $record['Image Alt Text'] ?? null,
                            'status'                      => 'processing',
                            'error_message'               => null 

                        ]
                    );

                    $payload = [
                        'title'                       => $product->title,
                        'body_html'                   => $product->body_html,
                        'vendor'                      => $product->vendor,
                        'product_type'                => $product->product_type,
                        'handle'                      => $product->handle,
                        'published'                   => $product->published,
                        'tags'                        => $product->tags,
                        'variant_sku'                 => $product->variant_sku,
                        'variant_price'               => $product->variant_price,
                        'variant_compare_at_price'    => $product->variant_compare_at_price,
                        'variant_requires_shipping'   => $product->variant_requires_shipping,
                        'variant_taxable'             => $product->variant_taxable,
                        'variant_inventory_tracker'   => $product->variant_inventory_tracker,
                        'variant_inventory_qty'       => $product->variant_inventory_qty,
                        'variant_inventory_policy'    => $product->variant_inventory_policy,
                        'variant_fulfillment_service' => $product->variant_fulfillment_service,
                        'variant_weight'              => $product->variant_weight,
                        'variant_weight_unit'         => $product->variant_weight_unit,
                        'image_src'                   => $product->image_src,
                        'image_position'              => $product->image_position,
                        'image_alt_text'              => $product->image_alt_text,
                    ];

                    $existingShopifyProduct = $shopify->findProductByHandle($product->handle);
                    $isUpdate = false;

                    if ($existingShopifyProduct) {
                        $isUpdate = true;
                        $shopifyResponse = $shopify->updateProduct($existingShopifyProduct['id'], $payload);

                        $product->shopify_product_id = $existingShopifyProduct['id'];
                        $variantId = $existingShopifyProduct['variants']['edges'][0]['node']['id'] ?? null;
                        $inventoryItemId = $existingShopifyProduct['variants']['edges'][0]['node']['inventoryItem']['id'] ?? null;
                        $userErrors = $shopifyResponse['data']['productUpdate']['userErrors'] ?? [];
                    } else {
                        $shopifyResponse = $shopify->createProduct($payload);

                        $shopifyId = $shopifyResponse['data']['productCreate']['product']['id'] ?? null;
                        $product->shopify_product_id = $shopifyId;
                        $variantId = $shopifyResponse['data']['productCreate']['product']['variants']['edges'][0]['node']['id'] ?? null;
                        $inventoryItemId = $shopifyResponse['data']['productCreate']['product']['variants']['edges'][0]['node']['inventoryItem']['id'] ?? null;
                        $userErrors = $shopifyResponse['data']['productCreate']['userErrors'] ?? [];
                    }

                   
                    if (!empty($userErrors)) {
                        throw new Exception("Shopify API User Error: " . json_encode($userErrors));
                    }

                  
                    $product->status = 'successful';
                    $product->save();

                   
                    if ($inventoryItemId && strtolower($product->variant_inventory_tracker) === 'shopify') {
                        $locationId = config('shopify.location_id', 'gid://shopify/Location/default');
                        $shopify->updateInventoryQuantity($inventoryItemId, $locationId, $product->variant_inventory_qty);
                    }

                    DB::commit();

                   
                    if ($isUpdate) {
                        ImportLog::create([
                            'upload_id' => $upload->id,
                            'type'      => 'info',
                            'message'   => "Line {$totalRows}: Successfully UPDATED existing product on Shopify. Handle: '{$product->handle}', SKU: '{$product->variant_sku}'."
                        ]);
                    } else {
                        ImportLog::create([
                            'upload_id' => $upload->id,
                            'type'      => 'success',
                            'message'   => "Line {$totalRows}: Successfully CREATED new product on Shopify. Title: '{$product->title}', Handle: '{$product->handle}'."
                        ]);
                    }
                } catch (Exception $e) {
                    DB::rollBack();
                    $hasErrors = true;

                   
                    if (isset($product) && $product->exists) {
                        $product->update([
                            'status'        => 'failed',
                            'error_message' => $e->getMessage()
                        ]);
                    }

                    Log::error("Failed to process line {$totalRows}: " . $e->getMessage());

                    ImportLog::create([
                        'upload_id' => $upload->id,
                        'type'      => 'error',
                        'message'   => "Line {$totalRows} FAILED processing. Product: '{$record['Title']}'. Error: " . $e->getMessage()
                    ]);
                }
            }
        } finally {
            fclose($csv);
        }

      
        $finalStatus = $hasErrors ? 'completed_with_errors' : 'completed';
        $upload->update([
            'status' => $finalStatus
        ]);

        ImportLog::create([
            'upload_id' => $upload->id,
            'type'      => $hasErrors ? 'warning' : 'success',
            'message'   => "CSV Batch processing ended with status: '" . strtoupper($finalStatus) . "'. Total parsed rows: {$totalRows}."
        ]);
    }
}

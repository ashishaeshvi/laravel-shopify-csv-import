<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ShopifyService
{
  protected string $url;

  public function __construct()
  {
    $this->url = "https://"
      . config('shopify.store_url')
      . "/admin/api/"
      . config('shopify.api_version')
      . "/graphql.json";
  }

  protected function graphql(string $query, array $variables = [])
  {
    $response = Http::withHeaders([
      'X-Shopify-Access-Token' => config('shopify.access_token'),
      'Content-Type' => 'application/json',
    ])->post($this->url, [
      'query' => $query,
      'variables' => $variables,
    ]);

    return $response->json();
  }

  public function findProductByHandle(string $handle)
  {
    $query = <<<'GRAPHQL'
query ($query: String!) {
  products(first: 1, query: $query) {
    edges {
      node {
        id
        title
        handle
        status
        variants(first: 1) {
          edges {
            node {
              id
              inventoryItem {
                id
              }
            }
          }
        }
      }
    }
  }
}
GRAPHQL;

    $response = $this->graphql($query, [
      'query' => "handle:$handle"
    ]);

    return $response['data']['products']['edges'][0]['node'] ?? null;
  }

  public function createProduct(array $data)
  {
    $mutation = <<<'GRAPHQL'
mutation productCreate($product: ProductCreateInput!) {
  productCreate(product: $product) {
    product {
      id
      title
      handle
      status
      variants(first: 1) {
        edges {
          node {
            id
            inventoryItem {
              id
            }
          }
        }
      }
    }
    userErrors {
      field
      message
    }
  }
}
GRAPHQL;

    $weightUnit = strtoupper($data['variant_weight_unit'] ?? 'KG');
    $unitMap = ['KG' => 'KILOGRAMS', 'G' => 'GRAMS', 'LB' => 'POUNDS', 'OZ' => 'OUNCES'];
    $formattedWeightUnit = $unitMap[$weightUnit] ?? 'KILOGRAMS';

    $variantData = [
      'sku' => $data['variant_sku'] ?? null,
      'price' => isset($data['variant_price']) ? (string)$data['variant_price'] : '0.00',
      'compareAtPrice' => !empty($data['variant_compare_at_price']) ? (string)$data['variant_compare_at_price'] : null,
      'requiresShipping' => filter_var($data['variant_requires_shipping'] ?? true, FILTER_VALIDATE_BOOLEAN),
      'taxable' => filter_var($data['variant_taxable'] ?? true, FILTER_VALIDATE_BOOLEAN),
      'weight' => isset($data['variant_weight']) ? (float)$data['variant_weight'] : null,
      'weightUnit' => $formattedWeightUnit,
      'inventoryPolicy' => strtoupper($data['variant_inventory_policy'] ?? 'DENY') === 'CONTINUE' ? 'CONTINUE' : 'DENY',
      'inventoryItem' => [
        'tracked' => (!empty($data['variant_inventory_tracker']) && strtolower($data['variant_inventory_tracker']) === 'shopify')
      ]
    ];

    $media = [];
    if (!empty($data['image_src'])) {
      $media[] = [
        'alt' => $data['image_alt_text'] ?? null,
        'mediaContentType' => 'IMAGE',
        'originalSource' => $data['image_src']
      ];
    }

    $variables = [
      'product' => [
        'title' => $data['title'] ?? '',
        'descriptionHtml' => $data['body_html'] ?? '',
        'vendor' => $data['vendor'] ?? '',
        'productType' => $data['product_type'] ?? '',
        'handle' => $data['handle'] ?? null,
        'status' => filter_var($data['published'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'ACTIVE' : 'DRAFT',
        'tags' => !empty($data['tags']) ? array_map('trim', explode(',', $data['tags'])) : [],
        'variants' => [$variantData]
      ]
    ];

    if (!empty($media)) {
      $variables['product']['media'] = $media;
    }

    return $this->graphql($mutation, $variables);
  }

  public function updateProduct(string $productId, array $data)
  {
    $mutation = <<<'GRAPHQL'
mutation productUpdate($product: ProductUpdateInput!) {
  productUpdate(product: $product) {
    product {
      id
      title
      handle
      status
    }
    userErrors {
      field
      message
    }
  }
}
GRAPHQL;

    $weightUnit = strtoupper($data['variant_weight_unit'] ?? 'KG');
    $unitMap = ['KG' => 'KILOGRAMS', 'G' => 'GRAMS', 'LB' => 'POUNDS', 'OZ' => 'OUNCES'];
    $formattedWeightUnit = $unitMap[$weightUnit] ?? 'KILOGRAMS';

    $variantData = [
      'sku' => $data['variant_sku'] ?? null,
      'price' => isset($data['variant_price']) ? (string)$data['variant_price'] : '0.00',
      'compareAtPrice' => !empty($data['variant_compare_at_price']) ? (string)$data['variant_compare_at_price'] : null,
      'requiresShipping' => filter_var($data['variant_requires_shipping'] ?? true, FILTER_VALIDATE_BOOLEAN),
      'taxable' => filter_var($data['variant_taxable'] ?? true, FILTER_VALIDATE_BOOLEAN),
      'weight' => isset($data['variant_weight']) ? (float)$data['variant_weight'] : null,
      'weightUnit' => $formattedWeightUnit,
      'inventoryPolicy' => strtoupper($data['variant_inventory_policy'] ?? 'DENY') === 'CONTINUE' ? 'CONTINUE' : 'DENY',
    ];

    if (!empty($data['variant_id'])) {
      $variantData['id'] = $data['variant_id'];
    }

    return $this->graphql($mutation, [
      'product' => [
        'id' => $productId,
        'title' => $data['title'] ?? '',
        'descriptionHtml' => $data['body_html'] ?? '',
        'vendor' => $data['vendor'] ?? '',
        'productType' => $data['product_type'] ?? '',
        'handle' => $data['handle'] ?? null,
        'status' => filter_var($data['published'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'ACTIVE' : 'DRAFT',
        'tags' => !empty($data['tags']) ? array_map('trim', explode(',', $data['tags'])) : [],
        'variants' => [$variantData]
      ]
    ]);
  }

  /**
   * Updates inventory quantity using Shopify's inventorySetQuantities mutation.
   * * @param string $inventoryItemId The GID of the variant's inventory item (e.g. "gid://shopify/InventoryItem/12345")
   * @param string $locationId The GID of the Shopify Location (e.g. "gid://shopify/Location/67890")
   * @param int $quantity The new total quantity to set
   */
  public function updateInventoryQuantity(string $inventoryItemId, string $locationId, int $quantity)
  {
    $mutation = <<<'GRAPHQL'
mutation inventorySetQuantities($input: InventorySetQuantitiesInput!) {
  inventorySetQuantities(input: $input) {
    inventoryAdjustmentGroup {
      createdAt
    }
    userErrors {
      field
      message
    }
  }
}
GRAPHQL;

    return $this->graphql($mutation, [
      'input' => [
        'name' => 'available',
        'reason' => 'correction',
        'quantities' => [
          [
            'inventoryItemId' => $inventoryItemId,
            'locationId' => $locationId,
            'quantity' => $quantity
          ]
        ]
      ]
    ]);
  }
}

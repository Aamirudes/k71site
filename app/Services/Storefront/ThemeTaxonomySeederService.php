<?php

namespace App\Services\Storefront;

use App\Models\ThemeCategory;
use App\Models\ThemeSubcategory;
use Illuminate\Support\Str;

class ThemeTaxonomySeederService
{
    public const TAXONOMY = [
        'portfolio-gallery' => [
            'name' => 'Portfolio & Gallery',
            'icon' => '✦',
            'description' => 'Creative portfolios, 3D WebGL experiences, photography archives, editorial lookbooks, filmography reels, and experimental websites.',
            'sort_order' => 1,
            'subcategories' => [
                ['Personal Portfolio', 'Portfolios'],
                ['Creative Designer Portfolio', 'Portfolios'],
                ['Photography', 'Visual & Media'],
                ['Digital Art', 'Visual & Media'],
                ['Illustration', 'Visual & Media'],
                ['Graphic Design', 'Design & Studios'],
                ['Creative Agency', 'Design & Studios'],
                ['Architecture & Interiors', 'Design & Studios'],
                ['Film & Video', 'Film & Motion'],
                ['Motion Design', 'Film & Motion'],
                ['3D Experiences', 'Interactive & WebGL'],
                ['Product Showcase', 'Interactive & WebGL'],
                ['Art Gallery', 'Curated Spaces'],
                ['Case Studies', 'Curated Spaces'],
                ['Editorial & Lookbooks', 'Curated Spaces'],
                ['Music & Entertainment', 'Culture'],
                ['Experimental Websites', 'Interactive & WebGL'],
            ],
        ],
        'ecommerce-stores' => [
            'name' => 'E-commerce & Online Stores',
            'icon' => '◈',
            'description' => 'Full-featured storefronts connected to real K71 products, variants, inventory, cart, checkout, and order processing.',
            'sort_order' => 2,
            'subcategories' => [
                // Fashion & Apparel
                ['Luxury Clothing', 'Fashion & Apparel'],
                ['Streetwear', 'Fashion & Apparel'],
                ["Men's Fashion", 'Fashion & Apparel'],
                ["Women's Fashion", 'Fashion & Apparel'],
                ["Kids' Clothing", 'Fashion & Apparel'],
                ['Ethnic & Traditional Wear', 'Fashion & Apparel'],
                ['Casual Wear', 'Fashion & Apparel'],
                ['Workwear', 'Fashion & Apparel'],
                ['Knitwear', 'Fashion & Apparel'],
                ['Fashion Lookbooks', 'Fashion & Apparel'],
                // Footwear
                ['Sneakers', 'Footwear'],
                ["Men's Shoes", 'Footwear'],
                ["Women's Shoes", 'Footwear'],
                ["Kids' Shoes", 'Footwear'],
                ['Sports Shoes', 'Footwear'],
                ['Luxury Footwear', 'Footwear'],
                ['Sandals & Slippers', 'Footwear'],
                // Beauty & Personal Care
                ['Perfumes & Fragrances', 'Beauty & Personal Care'],
                ['Skincare', 'Beauty & Personal Care'],
                ['Cosmetics', 'Beauty & Personal Care'],
                ['Haircare', 'Beauty & Personal Care'],
                ['Personal Care', 'Beauty & Personal Care'],
                // Accessories
                ['Watches', 'Accessories'],
                ['Jewellery', 'Accessories'],
                ['Eyewear', 'Accessories'],
                ['Bags', 'Accessories'],
                ['Wallets', 'Accessories'],
                ['Fashion Accessories', 'Accessories'],
                // Electronics & Technology
                ['Mobile Accessories', 'Electronics & Technology'],
                ['Computers & Laptops', 'Electronics & Technology'],
                ['Consumer Electronics', 'Electronics & Technology'],
                ['Gadgets', 'Electronics & Technology'],
                ['Gaming Accessories', 'Electronics & Technology'],
                ['Smart Devices', 'Electronics & Technology'],
                // Home & Lifestyle
                ['Furniture', 'Home & Lifestyle'],
                ['Lighting', 'Home & Lifestyle'],
                ['Home Decor', 'Home & Lifestyle'],
                ['Kitchen Products', 'Home & Lifestyle'],
                ['Home Improvement', 'Home & Lifestyle'],
                ['Plants & Gardening', 'Home & Lifestyle'],
                // Food & Consumer Products
                ['Bakery', 'Food & Consumer Products'],
                ['Coffee & Beverages', 'Food & Consumer Products'],
                ['Packaged Food', 'Food & Consumer Products'],
                ['Snacks', 'Food & Consumer Products'],
                ['Health Foods', 'Food & Consumer Products'],
                ['Gifts & Hampers', 'Food & Consumer Products'],
                // Specialised Stores
                ['Customised Gifts', 'Specialised Stores'],
                ['Toys & Collectibles', 'Specialised Stores'],
                ['Books', 'Specialised Stores'],
                ['Art Prints', 'Specialised Stores'],
                ['Music & Vinyl', 'Specialised Stores'],
                ['Sports Equipment', 'Specialised Stores'],
                ['Travel Products', 'Specialised Stores'],
                ['Digital Downloads', 'Specialised Stores'],
                ['Memberships & Subscriptions', 'Specialised Stores'],
                ['Other Products', 'Specialised Stores'],
            ],
        ],
        'business-corporate' => [
            'name' => 'Business & Corporate',
            'icon' => '▣',
            'description' => 'Company sites, SaaS flagships, architecture studios, logistics, hospitality, and high-converting lead generation experiences.',
            'sort_order' => 3,
            'subcategories' => [
                ['Company Websites', 'Corporate'],
                ['Corporate Websites', 'Corporate'],
                ['Startups', 'Technology & SaaS'],
                ['Creative Agencies', 'Agencies & Consulting'],
                ['Consulting Firms', 'Agencies & Consulting'],
                ['Digital Agencies', 'Agencies & Consulting'],
                ['SaaS & Technology', 'Technology & SaaS'],
                ['Professional Services', 'Corporate'],
                ['Construction', 'Industry & Build'],
                ['Architecture & Interior Design', 'Industry & Build'],
                ['Real Estate', 'Industry & Build'],
                ['Manufacturing', 'Industry & Build'],
                ['Logistics & Freight', 'Industry & Build'],
                ['Education & Training', 'Services'],
                ['Healthcare & Clinics', 'Services'],
                ['Hospitality', 'Hospitality & Travel'],
                ['Restaurants & Cafes', 'Hospitality & Travel'],
                ['Local Businesses', 'Services'],
                ['Personal Brands', 'Growth'],
                ['Lead Generation', 'Growth'],
                ['Landing Pages', 'Growth'],
            ],
        ],
    ];

    public function seed(): array
    {
        $catCount = 0;
        $subCount = 0;

        foreach (self::TAXONOMY as $slug => $data) {
            $category = ThemeCategory::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $data['name'],
                    'icon' => $data['icon'],
                    'description' => $data['description'],
                    'sort_order' => $data['sort_order'],
                    'is_active' => true,
                ]
            );
            $catCount++;

            foreach ($data['subcategories'] as $idx => [$name, $group]) {
                $subSlug = Str::slug($name);
                ThemeSubcategory::updateOrCreate(
                    ['category_id' => $category->id, 'slug' => $subSlug],
                    [
                        'name' => $name,
                        'group_label' => $group,
                        'sort_order' => $idx + 1,
                        'is_active' => true,
                    ]
                );
                $subCount++;
            }
        }

        return ['categories' => $catCount, 'subcategories' => $subCount];
    }
}

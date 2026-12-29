<?php

namespace Database\Seeders;

use App\Models\EmailEventRule;
use App\Models\EmailSetting;
use App\Models\EmailTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmailSystemSeeder extends Seeder
{
    public function run(): void
    {
        $adminIds = User::whereIn('role', ['admin', 'super_admin'])->pluck('id')->all();

        // 1. Ensure single EmailSetting row exists
        $settings = EmailSetting::current();
        if (empty($settings->sender_email)) {
            $settings->update([
                'sender_name' => config('mail.from.name', 'CampusDrop'),
                'sender_email' => config('mail.from.address', 'no-reply@campusdrop.com'),
                'reply_to_email' => config('mail.from.address', 'support@campusdrop.com'),
                'smtp_host' => config('mail.mailers.smtp.host', 'smtp.gmail.com'),
                'smtp_port' => (int) (config('mail.mailers.smtp.port') ?: 587),
                'brand_logo_url' => url('/images/logo-icon.jpg'),
            ]);
        }

        // 2. Event Rules + Allowed Variables + Default EN & BN Templates
        $definitions = self::eventDefinitions();

        foreach ($definitions as $idx => $def) {
            EmailEventRule::firstOrCreate(
                ['event_key' => $def['key']],
                [
                    'recipient_type' => $def['recipient'],
                    'label' => $def['label'],
                    'description' => $def['description'],
                    'is_enabled' => true,
                    'attach_invoice_pdf' => $def['pdf'] ?? false,
                    'admin_recipient_ids' => $def['recipient'] === 'admin' ? $adminIds : null,
                    'extra_recipient_emails' => [],
                    'sort_order' => $idx + 1,
                ]
            );

            foreach (['en', 'bn'] as $locale) {
                $tpl = $def['templates'][$locale];
                $exists = EmailTemplate::where('event_key', $def['key'])
                    ->where('locale', $locale)
                    ->first();

                if (!$exists) {
                    $created = EmailTemplate::create([
                        'event_key' => $def['key'],
                        'locale' => $locale,
                        'subject' => $tpl['subject'],
                        'heading' => $tpl['heading'],
                        'body' => $tpl['body'],
                        'button_text' => $tpl['button'],
                        'footer' => $tpl['footer'],
                        'allowed_variables' => $def['variables'],
                        'default_subject' => $tpl['subject'],
                        'default_heading' => $tpl['heading'],
                        'default_body' => $tpl['body'],
                        'default_button_text' => $tpl['button'],
                        'default_footer' => $tpl['footer'],
                    ]);
                    $created->snapshotVersion(null, 'Initial default template');
                }
            }
        }
    }

    public static function eventDefinitions(): array
    {
        return [
            // ================= ADMIN EVENTS =================
            [
                'key' => 'admin.user_registered',
                'recipient' => 'admin',
                'label' => 'New Account Registration',
                'description' => 'Alert admins when a new customer or supplier creates an account.',
                'variables' => ['user_name', 'user_email', 'user_phone', 'user_role', 'event_time', 'ip_address', 'device_info', 'admin_url'],
                'templates' => [
                    'en' => [
                        'subject' => '[Admin] New Account Registered: {user_name}',
                        'heading' => 'New Account Registration',
                        'body' => "A new user has registered on CampusDrop.\n\nName: {user_name}\nEmail: {user_email}\nPhone: {user_phone}\nRole: {user_role}\nDate & Time: {event_time}\nIP Address: {ip_address}\nDevice / Browser: {device_info}",
                        'button' => 'View Users in Admin',
                        'footer' => 'CampusDrop Admin Security Alerts',
                    ],
                    'bn' => [
                        'subject' => '[অ্যাডমিন] নতুন অ্যাকাউন্ট তৈরি হয়েছে: {user_name}',
                        'heading' => 'নতুন অ্যাকাউন্ট রেজিস্ট্রেশন',
                        'body' => "CampusDrop-এ একটি নতুন অ্যাকাউন্ট তৈরি হয়েছে।\n\nনাম: {user_name}\nইমেইল: {user_email}\nফোন: {user_phone}\nরোল: {user_role}\nতারিখ ও সময়: {event_time}\nIP ঠিকানা: {ip_address}\nডিভাইস / ব্রাউজার: {device_info}",
                        'button' => 'অ্যাডমিন প্যানেলে দেখুন',
                        'footer' => 'CampusDrop অ্যাডমিন সিকিউরিটি অ্যালার্ট',
                    ],
                ],
            ],
            [
                'key' => 'admin.user_login',
                'recipient' => 'admin',
                'label' => 'User Login Alert',
                'description' => 'Notify admins based on login alert mode (every login, new device/IP, or daily summary).',
                'variables' => ['user_name', 'user_email', 'event_time', 'ip_address', 'device_info', 'location', 'admin_url'],
                'templates' => [
                    'en' => [
                        'subject' => '[Admin] Login Alert: {user_name} ({ip_address})',
                        'heading' => 'Account Sign-In Detected',
                        'body' => "A user signed in to CampusDrop.\n\nName: {user_name}\nEmail: {user_email}\nDate & Time: {event_time}\nIP Address: {ip_address}\nDevice / Browser: {device_info}\nApproximate Location: {location}",
                        'button' => 'Open Activity Logs',
                        'footer' => 'CampusDrop Admin Security Monitoring',
                    ],
                    'bn' => [
                        'subject' => '[অ্যাডমিন] লগইন অ্যালার্ট: {user_name} ({ip_address})',
                        'heading' => 'অ্যাকাউন্টে নতুন লগইন হয়েছে',
                        'body' => "একজন ব্যবহারকারী CampusDrop-এ লগইন করেছেন।\n\nনাম: {user_name}\nইমেইল: {user_email}\nতারিখ ও সময়: {event_time}\nIP ঠিকানা: {ip_address}\nডিভাইস / ব্রাউজার: {device_info}\nআনুমানিক অবস্থান: {location}",
                        'button' => 'অ্যাক্টিভিটি লগ দেখুন',
                        'footer' => 'CampusDrop অ্যাডমিন সিকিউরিটি মনিটরিং',
                    ],
                ],
            ],
            [
                'key' => 'admin.login_daily_summary',
                'recipient' => 'admin',
                'label' => 'Daily Login Summary',
                'description' => 'Digest of user logins when Login Alert Mode is set to Daily Summary.',
                'variables' => ['summary_date', 'login_count', 'summary_rows', 'admin_url'],
                'templates' => [
                    'en' => [
                        'subject' => '[Admin] Daily Login Summary — {summary_date} ({login_count} logins)',
                        'heading' => 'Daily Login Digest',
                        'body' => "Here is the summary of logins recorded on {summary_date}.\n\nTotal logins: {login_count}\n\n{summary_rows}",
                        'button' => 'View Full Logs',
                        'footer' => 'CampusDrop Scheduled Digest',
                    ],
                    'bn' => [
                        'subject' => '[অ্যাডমিন] দৈনিক লগইন সারসংক্ষেপ — {summary_date} ({login_count} টি লগইন)',
                        'heading' => 'দৈনিক লগইন সারসংক্ষেপ',
                        'body' => "{summary_date} তারিখের লগইনের সারসংক্ষেপ:\n\nমোট লগইন: {login_count}\n\n{summary_rows}",
                        'button' => 'সব লগ দেখুন',
                        'footer' => 'CampusDrop নির্ধারিত ডাইজেস্ট',
                    ],
                ],
            ],
            [
                'key' => 'admin.order_created',
                'recipient' => 'admin',
                'label' => 'New Order Placed',
                'description' => 'Immediate notification to admins when a customer places a new order.',
                'pdf' => true,
                'variables' => ['order_number', 'customer_name', 'customer_email', 'customer_phone', 'order_items', 'total_quantity', 'order_subtotal', 'order_total', 'payment_method', 'payment_status', 'shipping_address', 'order_url'],
                'templates' => [
                    'en' => [
                        'subject' => '[Admin] New Order #{order_number} — {order_total}',
                        'heading' => 'New Order Received!',
                        'body' => "A new order has been placed on CampusDrop.\n\nOrder Number: #{order_number}\nCustomer: {customer_name}\nEmail: {customer_email}\nPhone: {customer_phone}\n\nItems:\n{order_items}\n\nTotal Quantity: {total_quantity} pcs\nSubtotal: {order_subtotal}\nGrand Total: {order_total}\nPayment Method: {payment_method}\nPayment Status: {payment_status}\n\nShipping Address:\n{shipping_address}",
                        'button' => 'View Order',
                        'footer' => 'CampusDrop Order Management System',
                    ],
                    'bn' => [
                        'subject' => '[অ্যাডমিন] নতুন অর্ডার #{order_number} — {order_total}',
                        'heading' => 'নতুন অর্ডার পাওয়া গেছে!',
                        'body' => "CampusDrop-এ একটি নতুন অর্ডার এসেছে।\n\nঅর্ডার নম্বর: #{order_number}\nগ্রাহক: {customer_name}\nইমেইল: {customer_email}\nফোন: {customer_phone}\n\nপণ্য তালিকা:\n{order_items}\n\nমোট পরিমাণ: {total_quantity} পিস\nসাবটোটাল: {order_subtotal}\nসর্বমোট: {order_total}\nপেমেন্ট মাধ্যম: {payment_method}\nপেমেন্ট স্ট্যাটাস: {payment_status}\n\nডেলিভারি ঠিকানা:\n{shipping_address}",
                        'button' => 'অর্ডার দেখুন',
                        'footer' => 'CampusDrop অর্ডার ম্যানেজমেন্ট সিস্টেম',
                    ],
                ],
            ],

            // ================= SUPPLIER EVENTS (Fulfillment Only) =================
            [
                'key' => 'supplier.order_assigned',
                'recipient' => 'supplier',
                'label' => 'Order Assigned to Supplier',
                'description' => 'Sent to a supplier when an admin assigns an order to them (fulfillment details only).',
                'variables' => ['supplier_name', 'order_number', 'order_items', 'total_quantity', 'shipping_address', 'supplier_order_url'],
                'templates' => [
                    'en' => [
                        'subject' => 'A new order has been assigned to you — #{order_number}',
                        'heading' => 'New Production Order Assigned',
                        'body' => "Hello {supplier_name},\n\nA new order has been assigned to you for production and fulfillment.\n\nOrder Number: #{order_number}\n\nItems to Fulfil:\n{order_items}\n\nTotal Quantity: {total_quantity} pcs\n\nDelivery Details:\n{shipping_address}",
                        'button' => 'View Order',
                        'footer' => 'CampusDrop Supplier Fulfillment Portal',
                    ],
                    'bn' => [
                        'subject' => 'আপনাকে একটি নতুন অর্ডার দেওয়া হয়েছে — #{order_number}',
                        'heading' => 'নতুন প্রোডাকশন অর্ডার নির্ধারিত হয়েছে',
                        'body' => "প্রিয় {supplier_name},\n\nপ্রোডাকশন ও ডেলিভারির জন্য আপনাকে একটি নতুন অর্ডার দেওয়া হয়েছে।\n\nঅর্ডার নম্বর: #{order_number}\n\nতৈরি করার পণ্য:\n{order_items}\n\nমোট পরিমাণ: {total_quantity} পিস\n\nডেলিভারি তথ্য:\n{shipping_address}",
                        'button' => 'অর্ডার দেখুন',
                        'footer' => 'CampusDrop সাপ্লায়ার ফুলফিলমেন্ট পোর্টাল',
                    ],
                ],
            ],
            [
                'key' => 'supplier.order_reassigned',
                'recipient' => 'supplier',
                'label' => 'Order Reassigned (Removed)',
                'description' => 'Sent to the previous supplier when an order is reassigned to another manufacturer.',
                'variables' => ['supplier_name', 'order_number', 'total_quantity', 'supplier_order_url'],
                'templates' => [
                    'en' => [
                        'subject' => 'Order #{order_number} Has Been Reassigned',
                        'heading' => 'Order Assignment Updated',
                        'body' => "Hello {supplier_name},\n\nOrder #{order_number} ({total_quantity} pcs) has been reassigned and removed from your active production queue.\n\nPlease stop any pending fulfillment work on this order. Contact admin if you have questions.",
                        'button' => 'Open Supplier Portal',
                        'footer' => 'CampusDrop Supplier Fulfillment Portal',
                    ],
                    'bn' => [
                        'subject' => 'অর্ডার #{order_number} অন্যত্র স্থানান্তর করা হয়েছে',
                        'heading' => 'অর্ডার অ্যাসাইনমেন্ট পরিবর্তন',
                        'body' => "প্রিয় {supplier_name},\n\nঅর্ডার #{order_number} ({total_quantity} পিস) আপনার প্রোডাকশন তালিকা থেকে সরিয়ে অন্যত্র স্থানান্তর করা হয়েছে।\n\nঅনুগ্রহ করে এই অর্ডারের ওপর কোনো কাজ চালিয়ে যাবেন না। কোনো প্রশ্ন থাকলে অ্যাডমিনের সাথে যোগাযোগ করুন।",
                        'button' => 'সাপ্লায়ার পোর্টাল খুলুন',
                        'footer' => 'CampusDrop সাপ্লায়ার ফুলফিলমেন্ট পোর্টাল',
                    ],
                ],
            ],
            [
                'key' => 'supplier.order_cancelled',
                'recipient' => 'supplier',
                'label' => 'Order Cancelled (Supplier)',
                'description' => 'Sent to the assigned supplier when an order is cancelled.',
                'variables' => ['supplier_name', 'order_number', 'total_quantity', 'status_comment', 'supplier_order_url'],
                'templates' => [
                    'en' => [
                        'subject' => 'Order #{order_number} Cancelled — Stop Fulfillment',
                        'heading' => 'Order Cancelled',
                        'body' => "Hello {supplier_name},\n\nOrder #{order_number} ({total_quantity} pcs) has been CANCELLED.\n\nNote: {status_comment}\n\nPlease halt production or dispatch immediately.",
                        'button' => 'Open Supplier Portal',
                        'footer' => 'CampusDrop Supplier Fulfillment Portal',
                    ],
                    'bn' => [
                        'subject' => 'অর্ডার #{order_number} বাতিল করা হয়েছে',
                        'heading' => 'অর্ডার বাতিল',
                        'body' => "প্রিয় {supplier_name},\n\nঅর্ডার #{order_number} ({total_quantity} পিস) বাতিল করা হয়েছে।\n\nমন্তব্য: {status_comment}\n\nঅনুগ্রহ করে এখনই প্রোডাকশন বা ডেলিভারি বন্ধ করুন।",
                        'button' => 'সাপ্লায়ার পোর্টাল খুলুন',
                        'footer' => 'CampusDrop সাপ্লায়ার ফুলফিলমেন্ট পোর্টাল',
                    ],
                ],
            ],

            // ================= CUSTOMER EVENTS (ZERO Supplier Info!) =================
            [
                'key' => 'customer.order_confirmation',
                'recipient' => 'customer',
                'label' => 'Order Confirmation',
                'description' => 'Sent to the customer immediately after placing an order.',
                'pdf' => true,
                'variables' => ['customer_name', 'order_number', 'order_items', 'total_quantity', 'order_subtotal', 'order_shipping', 'order_total', 'payment_method', 'shipping_address', 'tracking_link'],
                'templates' => [
                    'en' => [
                        'subject' => 'Order Confirmed — #{order_number}',
                        'heading' => 'Thank You for Your Order!',
                        'body' => "Hi {customer_name},\n\nWe have received your order #{order_number} and our team is preparing it.\n\nOrder Details:\n{order_items}\n\nTotal Quantity: {total_quantity} pcs\nSubtotal: {order_subtotal}\nDelivery: {order_shipping}\nGrand Total: {order_total}\nPayment Method: {payment_method}\n\nShipping Address:\n{shipping_address}",
                        'button' => 'Track Order',
                        'footer' => 'Thank you for shopping with CampusDrop!',
                    ],
                    'bn' => [
                        'subject' => 'অর্ডার নিশ্চিত হয়েছে — #{order_number}',
                        'heading' => 'আপনার অর্ডারের জন্য ধন্যবাদ!',
                        'body' => "প্রিয় {customer_name},\n\nআমরা আপনার অর্ডার #{order_number} পেয়েছি এবং প্রস্তুত করার কাজ চলছে।\n\nঅর্ডারের বিবরণ:\n{order_items}\n\nমোট পরিমাণ: {total_quantity} পিস\nসাবটোটাল: {order_subtotal}\nডেলিভারি চার্জ: {order_shipping}\nসর্বমোট: {order_total}\nপেমেন্ট মাধ্যম: {payment_method}\n\nডেলিভারি ঠিকানা:\n{shipping_address}",
                        'button' => 'অর্ডার ট্র্যাক করুন',
                        'footer' => 'CampusDrop-এর সাথে কেনাকাটা করার জন্য ধন্যবাদ!',
                    ],
                ],
            ],
            [
                'key' => 'customer.order_processing',
                'recipient' => 'customer',
                'label' => 'Order Status: Processing',
                'description' => 'Sent to customer when order moves to processing/production started.',
                'variables' => ['customer_name', 'order_number', 'status', 'status_comment', 'order_items', 'total_quantity', 'order_total', 'tracking_link'],
                'templates' => [
                    'en' => [
                        'subject' => 'Order #{order_number} is now {status}',
                        'heading' => 'Your Order Is Being Processed',
                        'body' => "Hi {customer_name},\n\nYour order #{order_number} has been updated to: {status}\n\nNote: {status_comment}\n\nItems:\n{order_items}\nTotal Quantity: {total_quantity} pcs\nTotal: {order_total}",
                        'button' => 'Track Order',
                        'footer' => 'CampusDrop Production Team',
                    ],
                    'bn' => [
                        'subject' => 'অর্ডার #{order_number} এখন {status}',
                        'heading' => 'আপনার অর্ডারটি প্রসেস করা হচ্ছে',
                        'body' => "প্রিয় {customer_name},\n\nআপনার অর্ডার #{order_number}-এর নতুন অবস্থা: {status}\n\nমন্তব্য: {status_comment}\n\nপণ্য তালিকা:\n{order_items}\nমোট পরিমাণ: {total_quantity} পিস\nসর্বমোট: {order_total}",
                        'button' => 'অর্ডার ট্র্যাক করুন',
                        'footer' => 'CampusDrop প্রোডাকশন টিম',
                    ],
                ],
            ],
            [
                'key' => 'customer.order_assigned',
                'recipient' => 'customer',
                'label' => 'Order Status: Assigned',
                'description' => 'Sent to customer when order enters fulfillment assignment (never reveals supplier identity).',
                'variables' => ['customer_name', 'order_number', 'status', 'order_items', 'total_quantity', 'order_total', 'tracking_link'],
                'templates' => [
                    'en' => [
                        'subject' => 'Order #{order_number} — Assigned for Production',
                        'heading' => 'Production Team Assigned',
                        'body' => "Hi {customer_name},\n\nGreat news! Your order #{order_number} has been assigned to our production floor and will begin crafting shortly.\n\nItems:\n{order_items}\nTotal Quantity: {total_quantity} pcs\nTotal: {order_total}",
                        'button' => 'Track Order',
                        'footer' => 'CampusDrop Production Team',
                    ],
                    'bn' => [
                        'subject' => 'অর্ডার #{order_number} — প্রোডাকশনের জন্য নির্ধারিত',
                        'heading' => 'প্রোডাকশন শুরু হচ্ছে',
                        'body' => "প্রিয় {customer_name},\n\nসুখবর! আপনার অর্ডার #{order_number} আমাদের প্রোডাকশন টিমে পাঠানো হয়েছে এবং শীঘ্রই তৈরি শুরু হবে।\n\nপণ্য তালিকা:\n{order_items}\nমোট পরিমাণ: {total_quantity} পিস\nসর্বমোট: {order_total}",
                        'button' => 'অর্ডার ট্র্যাক করুন',
                        'footer' => 'CampusDrop প্রোডাকশন টিম',
                    ],
                ],
            ],
            [
                'key' => 'customer.order_shipped',
                'recipient' => 'customer',
                'label' => 'Order Status: Shipped',
                'description' => 'Sent to customer when order is dispatched / shipped.',
                'variables' => ['customer_name', 'order_number', 'status', 'status_comment', 'order_items', 'order_total', 'shipping_address', 'tracking_link'],
                'templates' => [
                    'en' => [
                        'subject' => 'Order #{order_number} Has Shipped!',
                        'heading' => 'Your Order Is on the Way',
                        'body' => "Hi {customer_name},\n\nYour order #{order_number} is now {status} and heading to your delivery address.\n\nNote: {status_comment}\n\nItems:\n{order_items}\nTotal: {order_total}\n\nDelivery Address:\n{shipping_address}",
                        'button' => 'Track Order',
                        'footer' => 'CampusDrop Delivery Team',
                    ],
                    'bn' => [
                        'subject' => 'অর্ডার #{order_number} ডেলিভারির জন্য পাঠানো হয়েছে!',
                        'heading' => 'আপনার অর্ডার পথে আছে',
                        'body' => "প্রিয় {customer_name},\n\nআপনার অর্ডার #{order_number} এখন {status} এবং আপনার ঠিকানার উদ্দেশ্যে রওনা হয়েছে।\n\nমন্তব্য: {status_comment}\n\nপণ্য তালিকা:\n{order_items}\nসর্বমোট: {order_total}\n\nডেলিভারি ঠিকানা:\n{shipping_address}",
                        'button' => 'অর্ডার ট্র্যাক করুন',
                        'footer' => 'CampusDrop ডেলিভারি টিম',
                    ],
                ],
            ],
            [
                'key' => 'customer.order_delivered',
                'recipient' => 'customer',
                'label' => 'Order Status: Delivered',
                'description' => 'Sent to customer when order is marked delivered.',
                'pdf' => true,
                'variables' => ['customer_name', 'order_number', 'status', 'order_items', 'order_total', 'tracking_link'],
                'templates' => [
                    'en' => [
                        'subject' => 'Order #{order_number} Delivered!',
                        'heading' => 'Order Delivered Successfully',
                        'body' => "Hi {customer_name},\n\nYour order #{order_number} has been marked as {status}. We hope you love your custom CampusDrop merchandise!\n\nItems:\n{order_items}\nTotal: {order_total}",
                        'button' => 'Track Order',
                        'footer' => 'Thank you for choosing CampusDrop!',
                    ],
                    'bn' => [
                        'subject' => 'অর্ডার #{order_number} ডেলিভারি সম্পন্ন হয়েছে!',
                        'heading' => 'ডেলিভারি সফলভাবে সম্পন্ন হয়েছে',
                        'body' => "প্রিয় {customer_name},\n\nআপনার অর্ডার #{order_number} সফলভাবে {status} হয়েছে। আশা করি আপনার কাস্টম CampusDrop পণ্যটি ভালো লেগেছে!\n\nপণ্য তালিকা:\n{order_items}\nসর্বমোট: {order_total}",
                        'button' => 'অর্ডার ট্র্যাক করুন',
                        'footer' => 'CampusDrop বেছে নেওয়ার জন্য ধন্যবাদ!',
                    ],
                ],
            ],
            [
                'key' => 'customer.order_cancelled',
                'recipient' => 'customer',
                'label' => 'Order Status: Cancelled',
                'description' => 'Sent to customer when order is cancelled.',
                'variables' => ['customer_name', 'order_number', 'status', 'status_comment', 'order_items', 'order_total', 'tracking_link'],
                'templates' => [
                    'en' => [
                        'subject' => 'Order #{order_number} Cancelled',
                        'heading' => 'Order Cancelled',
                        'body' => "Hi {customer_name},\n\nYour order #{order_number} has been {status}.\n\nReason / Note: {status_comment}\n\nItems:\n{order_items}\nTotal: {order_total}\n\nIf you have any questions, please reply to this email.",
                        'button' => 'Track Order',
                        'footer' => 'CampusDrop Support Team',
                    ],
                    'bn' => [
                        'subject' => 'অর্ডার #{order_number} বাতিল করা হয়েছে',
                        'heading' => 'অর্ডার বাতিল',
                        'body' => "প্রিয় {customer_name},\n\nআপনার অর্ডার #{order_number} বাতিল ({status}) করা হয়েছে।\n\nকারণ / মন্তব্য: {status_comment}\n\nপণ্য তালিকা:\n{order_items}\nসর্বমোট: {order_total}\n\nকোনো প্রশ্ন থাকলে এই ইমেইলে রিপ্লাই দিন।",
                        'button' => 'অর্ডার ট্র্যাক করুন',
                        'footer' => 'CampusDrop সাপোর্ট টিম',
                    ],
                ],
            ],

            // ================= AUTH / PASSWORD RESET OTP EVENTS =================
            [
                'key' => 'auth.password_reset_otp',
                'recipient' => 'customer',
                'label' => 'Password Reset OTP',
                'description' => '6-digit one-time password sent when a user requests a password reset (OTP is never stored in Email Logs).',
                'variables' => ['name', 'otp', 'expiry_minutes', 'ip_address', 'event_time'],
                'templates' => [
                    'en' => [
                        'subject' => 'Your CampusDrop Password Reset OTP',
                        'heading' => 'Reset Your Password',
                        'body' => "Hi {name},\n\nUse the following 6-digit one-time code (OTP) to reset your CampusDrop password:\n\nOTP Code: {otp}\n\nThis code expires in {expiry_minutes} minutes and can only be used once.\n\nRequest Time: {event_time}\nIP Address: {ip_address}\n\nIf you did not request a password reset, you can safely ignore this email.",
                        'button' => null,
                        'footer' => 'CampusDrop Account Security — Never share this code with anyone.',
                    ],
                    'bn' => [
                        'subject' => 'আপনার CampusDrop পাসওয়ার্ড রিসেট OTP',
                        'heading' => 'পাসওয়ার্ড রিসেট করুন',
                        'body' => "প্রিয় {name},\n\nআপনার CampusDrop পাসওয়ার্ড রিসেট করতে নিচের ৬ ডিজিটের ওয়ান-টাইম কোড (OTP) ব্যবহার করুন:\n\nOTP কোড: {otp}\n\nএই কোডটি {expiry_minutes} মিনিট মেয়াদী এবং শুধুমাত্র একবার ব্যবহার করা যাবে।\n\nসময়: {event_time}\nIP ঠিকানা: {ip_address}\n\nআপনি যদি এই অনুরোধ না করে থাকেন, তবে ইমেইলটি উপেক্ষা করুন।",
                        'button' => null,
                        'footer' => 'CampusDrop অ্যাকাউন্ট সিকিউরিটি — এই কোডটি কারো সাথে শেয়ার করবেন না।',
                    ],
                ],
            ],
            [
                'key' => 'auth.password_changed',
                'recipient' => 'customer',
                'label' => 'Password Changed Confirmation',
                'description' => 'Security alert sent to the user immediately after a password reset (never includes password or OTP).',
                'variables' => ['name', 'event_time', 'ip_address', 'device_info'],
                'templates' => [
                    'en' => [
                        'subject' => 'Your CampusDrop Password Was Changed',
                        'heading' => 'Password Successfully Changed',
                        'body' => "Hi {name},\n\nYour CampusDrop account password was just changed.\n\nDate & Time: {event_time}\nIP Address: {ip_address}\nDevice / Browser: {device_info}\n\nAll other active sessions have been signed out for your security.\nIf you did NOT make this change, contact support immediately.",
                        'button' => null,
                        'footer' => 'CampusDrop Account Security',
                    ],
                    'bn' => [
                        'subject' => 'আপনার CampusDrop পাসওয়ার্ড পরিবর্তন করা হয়েছে',
                        'heading' => 'পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে',
                        'body' => "প্রিয় {name},\n\nআপনার CampusDrop অ্যাকাউন্টের পাসওয়ার্ড এইমাত্র পরিবর্তন করা হয়েছে।\n\nতারিখ ও সময়: {event_time}\nIP ঠিকানা: {ip_address}\nডিভাইস / ব্রাউজার: {device_info}\n\nনিরাপত্তার জন্য আপনার অন্যান্য সব সেশন লগআউট করা হয়েছে।\nআপনি যদি এটি না করে থাকেন, অবিলম্বে সাপোর্টে যোগাযোগ করুন।",
                        'button' => null,
                        'footer' => 'CampusDrop অ্যাকাউন্ট সিকিউরিটি',
                    ],
                ],
            ],
        ];
    }
}

<?php

namespace App\Http\Controllers\CenterUser\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Worker;
use App\Models\Sale;
use App\Models\Vacation;
use App\Models\UserUsedCard;
use App\Models\UserUsedDiscount;
use App\Models\UserUsedPackage;
use App\Models\BuyProduct;
use App\Models\UserWallet;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use niklasravnsborg\LaravelPdf\Facades\Pdf;
use App\Models\SaleTip;
use Illuminate\Support\Facades\DB;

class DailyReportController extends Controller
{
    public function daily_report(Request $request)
    {
        $can = 'VIEW_DAILY_REPORTS';
        if (!auth('center_user')->user()->can($can, 'center_api')) {
            return abort(403);
        }

        $date = $request->date ?? now()->format('Y-m-d');
        $selected_branch = $request->branch_id;
        $centerUserBranchId = auth('center_user')->user()->branch_id ?? null;
        // Prefer selected branch; otherwise lock non–Super Admin to their own branch
        $branch_id_filter = $selected_branch
            ?: (get_user_role() != 1 ? $centerUserBranchId : null);


        $result = [];
        $users = [];
        $firstusers = [];
        $secondusers = [];
        $restusers = [];
        $report = "";
        $users_with_prices = [];
        $users_with_commission = [];
        $users_with_tips = [];
        $payments_with_prices = [];
        $payments_type = [];
        $booking_with_discount = [];
        $memberShipCardsUsers = [];
        $selected_memberShipCardsUsers = [];
        $discountUsers = [];
        $selected_discountUsers = [];
        $packageUsers = [];
        $selected_packageUsers = [];
        $booking_package_usage = [];

        // Initialize product details prices dynamically from payment methods
        $paymentMethods = get_payment_method_names();
        $product_details_prices = [];
        $wallet_details_prices = [];
        
        foreach ($paymentMethods as $method) {
            $product_details_prices[$method] = 0;
            $wallet_details_prices[$method] = 0;
        }

        if (!empty($date)) {
            $date = date('Y-m-d', strtotime($date));
            // Use whereDate so timezone-cast booking_date (Asia/Dubai) still matches Y-m-d
            $temp_report = Booking::whereDate('booking_date', $date)
                ->whereHas('details', function ($query) {
                    $query->where('status', 'confirmed');
                })
                ->with(['details' => function ($query) {
                    $query->where('status', 'confirmed');
                }]);

            if ($branch_id_filter) {
                $temp_report->where('branch_id', $branch_id_filter);
            }
            $report = $temp_report->get();
            Log::info('daily_report bookings', [
                'date' => $date,
                'branch_id_filter' => $branch_id_filter,
                'count' => $report->count(),
                'worker_ids' => $report->flatMap(fn ($b) => $b->details->pluck('worker_id'))->unique()->values()->all(),
            ]);

            $payments_type = get_payment_types();
            $payments_type_list = [];
            $payments_with_prices = [];
            foreach ($payments_type as $index => $item) {
                $payments_type_list[$index] = 0;
                $payments_with_prices[$index] = [];
            }
            // Add 'wallet' to payment types list if not already present (for bookings with empty payment_type)
            if (!isset($payments_type_list['wallet'])) {
                $payments_type_list['wallet'] = 0;
                $payments_with_prices['wallet'] = [];
            }

            $temp_users = Worker::query()->orderBy('id');
            if ($branch_id_filter) {
                $temp_users->where('branch_id', $branch_id_filter);
            } elseif (get_user_role() != 1 && $centerUserBranchId) {
                $temp_users->where('branch_id', $centerUserBranchId);
            }

            // Load once, then slice — do NOT reuse skip()/take() on the same builder
            // (previous code left LIMIT 33 on restusers and dropped later workers from $result)
            $users = $temp_users->get();
            $firstusers = $users->slice(0, 16)->values();
            $secondusers = $users->slice(16, 16)->values();
            $restusers = $users->slice(32)->values();

            // Initialize buckets for ALL workers so bookings are never silently skipped
            foreach ($users as $user) {
                $result[$user->id] = $payments_type_list;
                $users_with_prices[$user->id] = [];
                $users_with_commission[$user->id] = [];
                $users_with_tips[$user->id] = [];
            }


            $temp_memberShipCards = UserUsedCard::with('booking', 'booking.details')->whereRaw('DATE(created_at)="' . $date . '"');
            if ($branch_id_filter) {
                $temp_memberShipCards->whereHas('booking', function ($query) use ($branch_id_filter) {
                    return $query->where('branch_id', $branch_id_filter);
                });
            }

            $memberShipCards = $temp_memberShipCards->get();
            if (!$memberShipCards->isEmpty()) {
                foreach ($memberShipCards as $memberShipCard) {
                    $amount = $memberShipCard->amount;
                    if (!empty($memberShipCard->booking) && !empty($memberShipCard->booking->details)) {
                        foreach ($memberShipCard->booking->details as $detail) {
                            $user_amount = ($detail->price * $amount) / 100;
                            if (isset($memberShipCardsUsers[$detail->worker_id])) {
                                $memberShipCardsUsers[$detail->worker_id]['amount'] += $user_amount;
                                $memberShipCardsUsers[$detail->worker_id]['amountArr'][] = $user_amount;
                                $memberShipCardsUsers[$detail->worker_id]['discountValueArr'][] = $this->formatDiscountTableAmount($amount, 'percentage');
                                $memberShipCardsUsers[$detail->worker_id]['detailsArr'][] = $memberShipCard->booking;
                                $memberShipCardsUsers[$detail->worker_id]['codesArr'][] = $memberShipCard->code;
                                $memberShipCardsUsers[$detail->worker_id]['notesArr'][] = $memberShipCard->booking->notes ?? '';

                            } else {
                                $memberShipCardsUsers[$detail->worker_id]['amount'] = $user_amount;
                                $memberShipCardsUsers[$detail->worker_id]['amountArr'][] = $user_amount;
                                $memberShipCardsUsers[$detail->worker_id]['discountValueArr'][] = $this->formatDiscountTableAmount($amount, 'percentage');
                                $memberShipCardsUsers[$detail->worker_id]['detailsArr'][] = $memberShipCard->booking;
                                $memberShipCardsUsers[$detail->worker_id]['codesArr'][] = $memberShipCard->code;
                                $memberShipCardsUsers[$detail->worker_id]['code'] = $memberShipCard->code;
                                $memberShipCardsUsers[$detail->worker_id]['booking_id'] = $memberShipCard->booking->id;
                                $memberShipCardsUsers[$detail->worker_id]['notesArr'][] = $memberShipCard->booking->notes ?? ''; 

                            }

                            if (isset($booking_with_discount[$memberShipCard->booking->id])) {
                                if (isset($booking_with_discount[$memberShipCard->booking->id][$detail->worker_id][$detail->service_id])) {
                                    $booking_with_discount[$memberShipCard->booking->id][$detail->worker_id][$detail->service_id] += $user_amount;
                                } else {
                                    $booking_with_discount[$memberShipCard->booking->id][$detail->worker_id][$detail->service_id] = $user_amount;
                                }
                            } else {
                                $booking_with_discount[$memberShipCard->booking->id][$detail->worker_id][$detail->service_id] = $user_amount;
                            }
                        }
                    }
                }
            }

            $temp_discount = UserUsedDiscount::with('booking', 'booking.details', 'discount_code')->whereRaw('DATE(created_at)="' . $date . '"');
            if ($branch_id_filter) {
                $temp_discount->whereHas('booking', function ($query) use ($branch_id_filter) {
                    return $query->where('branch_id', $branch_id_filter);
                });
            }

            $discount = $temp_discount->get();
            if (!$discount->isEmpty()) {
                foreach ($discount as $static) {
                    $amount = $static->discount_code?->amount ?? $static->amount;
                    $discountType = $static->discount_code?->type ?? $static->type;
                    $tableDiscountValue = $this->formatDiscountTableAmount($amount, $discountType);
                    if (!empty($static->booking) && !empty($static->booking->details)) {
                        foreach ($static->booking->details as $detail) {
                            if ($discountType == "fixed") {
                                $user_amount = $amount;
                            } else {
                                $user_amount = ($detail->price * $amount) / 100;
                            }

                            if (isset($discountUsers    [$detail->worker_id])) {
                                $discountUsers[$detail->worker_id]['amount'] += $user_amount;
                                $discountUsers[$detail->worker_id]['amountArr'][] = $user_amount;
                                $discountUsers[$detail->worker_id]['discountValueArr'][] = $tableDiscountValue;
                                $discountUsers[$detail->worker_id]['detailsArr'][] = $static->booking;
                                $discountUsers[$detail->worker_id]['codesArr'][] = $static->code;
                                $discountUsers[$detail->worker_id]['notesArr'][] = $static->booking->notes ?? ''; 
                            } else {
                                $discountUsers[$detail->worker_id]['amount'] = $user_amount;
                                $discountUsers[$detail->worker_id]['booking_id'] = $static->booking->id;
                                $discountUsers[$detail->worker_id]['amountArr'][] = $user_amount;
                                $discountUsers[$detail->worker_id]['discountValueArr'][] = $tableDiscountValue;
                                $discountUsers[$detail->worker_id]['detailsArr'][] = $static->booking;
                                $discountUsers[$detail->worker_id]['codesArr'][] = $static->code;
                                $discountUsers[$detail->worker_id]['notesArr'][] = $static->booking->notes ?? '';
                            }

                            if (isset($booking_with_discount[$static->booking->id])) {
                                if (isset($booking_with_discount[$static->booking->id][$detail->worker_id][$detail->service_id])) {
                                    $booking_with_discount[$static->booking->id][$detail->worker_id][$detail->service_id] += $user_amount;
                                } else {
                                    $booking_with_discount[$static->booking->id][$detail->worker_id][$detail->service_id] = $user_amount;
                                }
                            } else {
                                $booking_with_discount[$static->booking->id][$detail->worker_id][$detail->service_id] = $user_amount;
                            }
                        }
                    }
                }
            }

            $temp_used_packages = UserUsedPackage::with(['booking', 'booking.details', 'userPackage.package'])
                ->whereRaw('DATE(created_at)="' . $date . '"');
            if ($branch_id_filter) {
                $temp_used_packages->whereHas('booking', function ($query) use ($branch_id_filter) {
                    return $query->where('branch_id', $branch_id_filter);
                });
            }

            foreach ($temp_used_packages->get() as $usedPackage) {
                if (empty($usedPackage->booking) || empty($usedPackage->booking->details)) {
                    continue;
                }

                $detail = $usedPackage->booking->details->first(function ($bookingDetail) use ($usedPackage) {
                    return (int) $bookingDetail->service_id === (int) $usedPackage->service_id;
                });
                if (!$detail) {
                    continue;
                }

                $user_amount = (float) $detail->price;
                $packageCode = $usedPackage->userPackage?->package?->name ?? '';

                if (isset($packageUsers[$detail->worker_id])) {
                    $packageUsers[$detail->worker_id]['amount'] += $user_amount;
                    $packageUsers[$detail->worker_id]['amountArr'][] = $user_amount;
                    $packageUsers[$detail->worker_id]['discountValueArr'][] = $user_amount;
                    $packageUsers[$detail->worker_id]['detailsArr'][] = $usedPackage->booking;
                    $packageUsers[$detail->worker_id]['codesArr'][] = $packageCode;
                    $packageUsers[$detail->worker_id]['notesArr'][] = $usedPackage->booking->notes ?? '';
                } else {
                    $packageUsers[$detail->worker_id]['amount'] = $user_amount;
                    $packageUsers[$detail->worker_id]['booking_id'] = $usedPackage->booking->id;
                    $packageUsers[$detail->worker_id]['amountArr'][] = $user_amount;
                    $packageUsers[$detail->worker_id]['discountValueArr'][] = $user_amount;
                    $packageUsers[$detail->worker_id]['detailsArr'][] = $usedPackage->booking;
                    $packageUsers[$detail->worker_id]['codesArr'][] = $packageCode;
                    $packageUsers[$detail->worker_id]['code'] = $packageCode;
                    $packageUsers[$detail->worker_id]['notesArr'][] = $usedPackage->booking->notes ?? '';
                }

                $booking_package_usage[$usedPackage->booking->id][$detail->worker_id][$detail->service_id] = $user_amount;
            }

            if (!$report->isEmpty()) {
                foreach ($report as $value) {
                    $full_name = $value->full_name;
                    $mobile = $value->mobile;
                    $notes = $value->notes;
                    
                    $is_default = $value->is_default 
                    ?? $value->client?->is_default 
                    ?? $value->user?->is_default 
                    ?? false;
                    $price = 0;
                    if (!empty($value->details)) {
                        foreach ($value->details as $detail) {
                            if (isset($result[$detail->worker_id])) {
                                $price = $detail->price;
                                $payment_type_select = $value->payment_type;
                                if (empty($value->payment_type)) {
                                    $payment_type_select = 'wallet';
                                }

                                array_push($users_with_prices[$detail->worker_id], $price);

                                // Check if commission exists (not null) - allow 0 values
                                if ($detail->commission !== null && $detail->commission !== '') {
                                    // Calculate commission based on commission_type
                                    $commission_amount = $detail->commission;
                                    if ($detail->commission_type == 'percentage') {
                                        // If percentage, calculate: (price * commission) / 100
                                        $commission_amount = ($price * floatval($detail->commission)) / 100;
                                    } elseif ($detail->commission_type == 'fixed') {
                                        // If fixed, use commission value directly
                                        $commission_amount = floatval($detail->commission);
                                    } else {
                                        // Backward compatibility: if commission_type is null, assume percentage
                                        $commission_amount = ($price * floatval($detail->commission)) / 100;
                                    }
                                    array_push($users_with_commission[$detail->worker_id], $commission_amount);
                                }

                                $free_price = 0;
                                if (isset($booking_with_discount[$value->id][$detail->worker_id][$detail->service_id])) {
                                    $free_price = $booking_with_discount[$value->id][$detail->worker_id][$detail->service_id];
                                }

                                if ($detail->is_free == 1) {
                                    $free_price += $detail->price;
                                }

                                if ($payment_type_select === 'multiple' && !empty($value->payment_methods)) {
                                    $bookingTotal = collect($value->details)->sum('price');
                                    if ($bookingTotal > 0) {
                                        foreach ($value->payment_methods as $pm) {
                                            $method = $pm['method'] ?? null;
                                            $pmAmount = floatval($pm['amount'] ?? 0);
                                            if ($method && $pmAmount > 0) {
                                                $proportion = $pmAmount / $bookingTotal;
                                                $distributedPrice = $price * $proportion;
                                                $distributedFreePrice = $free_price * $proportion;

                                                if (isset($result[$detail->worker_id][$method])) {
                                                    $result[$detail->worker_id][$method] += $distributedPrice;
                                                    $payments_with_prices[$method][$detail->worker_id][] = $this->operationPaymentEntry(
                                                        $distributedPrice,
                                                        $distributedFreePrice,
                                                        $mobile,
                                                        $is_default,
                                                        $notes
                                                    );
                                                }
                                            }
                                        }
                                    }
                                } else {
                                    if (!isset($result[$detail->worker_id][$payment_type_select])) {
                                        $result[$detail->worker_id][$payment_type_select] = 0;
                                        $payments_with_prices[$payment_type_select] = $payments_with_prices[$payment_type_select] ?? [];
                                    }
                                    $result[$detail->worker_id][$payment_type_select] += $price;
                                    $payments_with_prices[$payment_type_select][$detail->worker_id][] = $this->operationPaymentEntry(
                                        $price,
                                        $free_price,
                                        $mobile,
                                        $is_default,
                                        $notes
                                    );
                                }

                                if (isset($memberShipCardsUsers[$detail->worker_id]) && $value->id == $memberShipCardsUsers[$detail->worker_id]['booking_id'] && !in_array($detail->worker_id, $selected_memberShipCardsUsers)) {
                                    $temp = [];
                                    $temp['amount'] = $memberShipCardsUsers[$detail->worker_id]['amount'];
                                    $temp['details'] = $memberShipCardsUsers[$detail->worker_id]['amountArr'];
                                    $temp['detailsArr'] = $memberShipCardsUsers[$detail->worker_id]['detailsArr'];
                                    $temp['codesArr'] = $memberShipCardsUsers[$detail->worker_id]['codesArr'];
                                    $temp['discount_value'] = $memberShipCardsUsers[$detail->worker_id]['discountValueArr'][0] ?? null;
                                    $temp['discountValueArr'] = $memberShipCardsUsers[$detail->worker_id]['discountValueArr'] ?? [];
                                    $temp['notes'] = $memberShipCardsUsers[$detail->worker_id]['notesArr'] ?? [];
                                    $temp['type'] = "member_ship";
                                    $temp['code'] = $memberShipCardsUsers[$detail->worker_id]['code'];
                                    $temp['client_name'] = $full_name;
                                    $temp['is_default'] = $is_default;
                                    $payments_with_prices["free"][$detail->worker_id][] = $temp;
                                    array_push($selected_memberShipCardsUsers, $detail->worker_id);
                                }

                                if (isset($discountUsers[$detail->worker_id]) && $value->id == $discountUsers[$detail->worker_id]['booking_id'] && !in_array($detail->worker_id, $selected_discountUsers)) {
                                    $temp = [];
                                    $temp['amount'] = $discountUsers[$detail->worker_id]['amount'];
                                    $temp['type'] = "discount_code";
                                    $temp['code'] = "";
                                    $temp['details'] = $discountUsers[$detail->worker_id]['amountArr'];
                                    $temp['detailsArr'] = $discountUsers[$detail->worker_id]['detailsArr'];
                                    $temp['codesArr'] = $discountUsers[$detail->worker_id]['codesArr'];
                                    $temp['discount_value'] = $discountUsers[$detail->worker_id]['discountValueArr'][0] ?? null;
                                    $temp['discountValueArr'] = $discountUsers[$detail->worker_id]['discountValueArr'] ?? [];
                                    $temp['client_name'] = $mobile;
                                    $temp['is_default'] = $is_default;
                                    $temp['notes'] = $discountUsers[$detail->worker_id]['notesArr'] ?? [];
                                    $payments_with_prices["free"][$detail->worker_id][] = $temp;
                                    array_push($selected_discountUsers, $detail->worker_id);
                                }

                                $isPackageLine = isset($booking_package_usage[$value->id][$detail->worker_id][$detail->service_id]);

                                if (isset($packageUsers[$detail->worker_id]) && $value->id == $packageUsers[$detail->worker_id]['booking_id'] && !in_array($detail->worker_id, $selected_packageUsers)) {
                                    $temp = [];
                                    $temp['amount'] = $packageUsers[$detail->worker_id]['amount'];
                                    $temp['type'] = "package";
                                    $temp['code'] = $packageUsers[$detail->worker_id]['code'] ?? '';
                                    $temp['details'] = $packageUsers[$detail->worker_id]['amountArr'];
                                    $temp['detailsArr'] = $packageUsers[$detail->worker_id]['detailsArr'];
                                    $temp['codesArr'] = $packageUsers[$detail->worker_id]['codesArr'];
                                    $temp['discount_value'] = $packageUsers[$detail->worker_id]['amount'];
                                    $temp['discountValueArr'] = $packageUsers[$detail->worker_id]['discountValueArr'] ?? $packageUsers[$detail->worker_id]['amountArr'];
                                    $temp['client_name'] = $mobile;
                                    $temp['is_default'] = $is_default;
                                    $temp['notes'] = $packageUsers[$detail->worker_id]['notesArr'] ?? []; $temp['notes'] = $notes;
                                    $payments_with_prices["free"][$detail->worker_id][] = $temp;
                                    array_push($selected_packageUsers, $detail->worker_id);
                                }

                                if ($detail->is_free == 1 && !$isPackageLine) {
                                    $temp = [];
                                    $temp['amount'] = $detail->price;
                                    $temp['type'] = "free_service";
                                    $temp['code'] = "";
                                    $temp['discount_value'] = $detail->price;
                                    $temp['client_name'] = $mobile;
                                    $temp['is_default'] = $is_default;
                                    $temp['notes'] = $notes;
                                    $payments_with_prices["free"][$detail->worker_id][] = $temp;
                                }
                            }
                        }
                    }
                }
            }

            // Tips from sales.tip + sales.worker_id (not booking_details)
          /*
|--------------------------------------------------------------------------
| NEW (post-patch): tips come from sale_tips
|--------------------------------------------------------------------------
| One row per worker. Joined with sales for the sale-date + branch filter
| so a sale created today still shows on today's report regardless of
| when addTipToSale() was called.
*/
$temp_sale_tips_new = SaleTip::query()
->join('sales', 'sales.id', '=', 'sale_tips.sale_id')
->whereNull('sales.deleted_at')          // ✅ ignore deleted sales
->whereRaw('DATE(sales.created_at)="' . $date . '"')
->where('sale_tips.tip', '>', 0);

if ($branch_id_filter) {
$temp_sale_tips_new->where('sales.branch_id', $branch_id_filter);
}

foreach ($temp_sale_tips_new->get(['sale_tips.worker_id', 'sale_tips.tip']) as $saleTip) {
if (isset($users_with_tips[$saleTip->worker_id])) {
    $users_with_tips[$saleTip->worker_id][] = (float) $saleTip->tip;
}
}

            /*
            |--------------------------------------------------------------------------
            | LEGACY (pre-patch): tips still stored on sales.worker_id + sales.tip
            |--------------------------------------------------------------------------
            | Kept so historical records that predate the sale_tips table still
            | appear in reports.
            |
            | whereNotExists('sale_tips') prevents double-counting on any sale that
            | has BOTH a legacy sales.worker_id AND a sale_tips entry (e.g. a pre-
            | patch sale that later received addTipToSale()).
            */
            $temp_sales_tips_legacy = Sale::query()
            ->whereRaw('DATE(created_at)="' . $date . '"')  
            ->whereNotNull('worker_id')
            ->where('tip', '>', 0)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('sale_tips')
                    ->whereColumn('sale_tips.sale_id', 'sales.id');
            });

            if ($branch_id_filter) {
            $temp_sales_tips_legacy->where('branch_id', $branch_id_filter);
            }

            foreach ($temp_sales_tips_legacy->get(['worker_id', 'tip']) as $sale) {
            if (isset($users_with_tips[$sale->worker_id])) {
                $users_with_tips[$sale->worker_id][] = (float) $sale->tip;
            }
            }

            $temp_BuyProduct = BuyProduct::query()
                ->with(['details.product', 'sale'])
                ->whereDate('created_at', $date);

            if ($branch_id_filter) {
                $temp_BuyProduct->where(function ($q) use ($branch_id_filter) {
                    $q->whereHas('sale', function ($saleQ) use ($branch_id_filter) {
                        $saleQ->where('branch_id', $branch_id_filter);
                    })->orWhereHas('worker', function ($workerQ) use ($branch_id_filter) {
                        $workerQ->where('branch_id', $branch_id_filter);
                    })->orWhereHas('sales_worker', function ($workerQ) use ($branch_id_filter) {
                        $workerQ->where('branch_id', $branch_id_filter);
                    });
                });
            }

            $BuyProduct = $temp_BuyProduct->get();
            if (!$BuyProduct->isEmpty()) {
                foreach ($BuyProduct as $BuyProduct_item) {
                    $temp = [
                        "amount" => 0,
                        "products" => []
                    ];
                    $orderPrice = 0;
                    $reportWorkerId = $BuyProduct_item->reportWorkerId();

                    if (!$BuyProduct_item->details->isEmpty()) {
                        foreach ($BuyProduct_item->details as $detail) {
                            if (!isset($product_details_prices[$BuyProduct_item->payment_type])) {
                                $product_details_prices[$BuyProduct_item->payment_type] = 0;
                            }

                            $product_price = $BuyProduct_item->detailSalePrice($detail);
                            $product_details_prices[$BuyProduct_item->payment_type] += $product_price;
                            $orderPrice += $product_price;
                            $temp["products"][] = $detail;
                        }

                        if ($reportWorkerId && isset($result[$reportWorkerId][$BuyProduct_item->payment_type])) {
                            $result[$reportWorkerId][$BuyProduct_item->payment_type] += $orderPrice;
                            $temp["amount"] = $orderPrice;
                            $temp["comment"] = $BuyProduct_item->comment;
                            $payments_with_prices[$BuyProduct_item->payment_type][$reportWorkerId][] = $temp;
                        }
                    }

                    $commissionAmount = $BuyProduct_item->resolvedCommissionAmount((float) $orderPrice);
                    if ($reportWorkerId && $commissionAmount != 0) {
                        if (!isset($users_with_commission[$reportWorkerId])) {
                            $users_with_commission[$reportWorkerId] = [];
                        }
                        $users_with_commission[$reportWorkerId][] = $commissionAmount;
                    }

                    if ($reportWorkerId && isset($users_with_tips[$reportWorkerId]) && !empty($BuyProduct_item->tip)) {
                        $users_with_tips[$reportWorkerId][] = $BuyProduct_item->tip;
                    }
                }
            }

            $temp_get_wallets = UserWallet::query()
                ->select('users_wallets.*')
                ->whereRaw('DATE(users_wallets.created_at)="' . $date . '"');

            // Filter by users_wallets.branch_id (center user branch at assign time).
            // Legacy rows without wallet branch_id: fall back to customer users.branch_id.
            if ($branch_id_filter) {
                $temp_get_wallets->where(function ($q) use ($branch_id_filter) {
                    $q->where('users_wallets.branch_id', $branch_id_filter)
                        ->orWhere(function ($legacy) use ($branch_id_filter) {
                            $legacy->whereNull('users_wallets.branch_id')
                                ->whereHas('user', function ($userQ) use ($branch_id_filter) {
                                    $userQ->where('branch_id', $branch_id_filter);
                                });
                        });
                });
            }

            $get_wallets = $temp_get_wallets->get();
            if (!$get_wallets->isEmpty()) {
                foreach ($get_wallets as $get_wallet) {
                    // Ensure dynamic wallet payment method key exists
                    if (!isset($wallet_details_prices[$get_wallet->wallet_type])) {
                        $wallet_details_prices[$get_wallet->wallet_type] = 0;
                    }
                    $wallet_details_prices[$get_wallet->wallet_type] += $get_wallet->invoiced_amount;

                    if (isset($users_with_commission[$get_wallet->worker_id]) && $get_wallet->commission !== null && $get_wallet->commission !== '') {
                        $walletBase = floatval($get_wallet->invoiced_amount ?? $get_wallet->amount ?? 0);
                        array_push(
                            $users_with_commission[$get_wallet->worker_id],
                            resolve_stored_commission($get_wallet->commission, $get_wallet->commission_type, $walletBase, false)
                        );
                    }
                    if (isset($users_with_tips[$get_wallet->worker_id])) {
                        array_push($users_with_tips[$get_wallet->worker_id], $get_wallet->tip);
                    }
                }
            }

            $temp_get_packages = UserPackage::whereRaw('DATE(users_packages.created_at)="' . $date . '"');
            if ($branch_id_filter) {
                $temp_get_packages = $temp_get_packages
                    ->join('users', 'users.id', '=', 'users_packages.user_id')
                    ->where('users.branch_id', $branch_id_filter)
                    ->select('users_packages.*');
            }

            $get_packages = $temp_get_packages->get();
            if (!$get_packages->isEmpty()) {
                foreach ($get_packages as $get_package) {
                    // We sum all package sales into the 'package' key as requested
                    if (!isset($wallet_details_prices['package'])) {
                        $wallet_details_prices['package'] = 0;
                    }
                    $wallet_details_prices['package'] += $get_package->price;
                }
            }
        }

        $formattedDate = Carbon::now();
        if ($date) {
            $formattedDate = Carbon::createFromFormat("Y-m-d", $date);
        }
        $vacationsWorkerIds = Vacation::whereRaw('DATE(day)=\'' . $formattedDate->format("Y-m-d") . '\'')->get()->pluck("worker_id")->toArray();

        $template = (string)view('CenterUser.SubViews.Report.template.daily_report', compact(
            'date',
            'users',
            'firstusers',
            'secondusers',
            'restusers',
            'users_with_prices',
            'payments_with_prices',
            'payments_type',
            'product_details_prices',
            'wallet_details_prices',
            'users_with_commission',
            'users_with_tips',
            'vacationsWorkerIds'
        ));
        if (isset($request->is_pdf)) {
            $options = [
                'format' => 'A4', // Custom paper size (width, height) in points
                'orientation' => 'landscape', // or 'landscape'
                'margin_top' => 1,
                'margin_bottom' => 1,
                'margin_left' => 1,
                'margin_right' => 1,
            ];

            $pdf = Pdf::loadview('CenterUser.SubViews.Report.pdf.daily_report', compact(
                'template',
            ), [], $options);
            return $pdf->stream('daily_report.pdf');
        }

        $temp_branches = Branch::query();
        if (get_user_role() != 1) {
            $temp_branches->where('id', auth('center_user')->user()->branch_id);
        }
        $branches = $temp_branches->get();
        return view('CenterUser.SubViews.Report.daily_report', compact(
            'date',
            'template',
            'branches',
            'selected_branch',
            'request',
        ));
    }

    private function operationPaymentEntry($price, $free_price, $mobile, $is_default, $notes)
    {
        return $price - $free_price;
    }

    private function formatDiscountTableAmount($amount, $type = 'percentage'): string
    {
        $value = rtrim(rtrim(number_format((float) $amount, 2, '.', ''), '0'), '.');
        if ($value === '') {
            $value = '0';
        }

        if (strtolower((string) $type) === 'percentage') {
            return $value . '%';
        }

        return $value;
    }
}
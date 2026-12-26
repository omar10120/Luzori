<?php

namespace App\Enums;

enum SettingEnum: string
{
    case purchase_code = "purchase code";
    case language = "language";
    case tips = "tips";
    case invoice_info = "invoice_info";
    case business_type = "business_type";
}

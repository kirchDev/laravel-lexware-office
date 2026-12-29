<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum PaymentItemType: string
{
    case PartPaymentFinancialTransaction = 'partPaymentFinancialTransaction';
    case PartPaymentCreditNote = 'partPaymentCreditNote';
    case PartPaymentCashBox = 'partPaymentCashBox';
    case ManualPayment = 'manualPayment';
    case CashDiscount = 'cashDiscount';
    case DunningCosts = 'dunningCosts';
    case CurrencyConversion = 'currencyConversion';
    case IrrecoverableReceivable = 'irrecoverableReceivable';
}

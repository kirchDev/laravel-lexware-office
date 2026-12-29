<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum VoucherType: string
{
    case SalesInvoice = 'salesinvoice';
    case SalesCreditNote = 'salescreditnote';
    case PurchaseInvoice = 'purchaseinvoice';
    case PurchaseCreditNote = 'purchasecreditnote';
    case Invoice = 'invoice';
    case DownPaymentInvoice = 'downpaymentinvoice';
    case CreditNote = 'creditnote';
    case OrderConfirmation = 'orderconfirmation';
    case Quotation = 'quotation';
    case DeliveryNote = 'deliverynote';
}

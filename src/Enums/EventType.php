<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum EventType: string
{
    case ArticleCreated = 'article.created';
    case ArticleChanged = 'article.changed';
    case ArticleDeleted = 'article.deleted';
    case ContactCreated = 'contact.created';
    case ContactChanged = 'contact.changed';
    case ContactDeleted = 'contact.deleted';
    case CreditNoteCreated = 'credit-note.created';
    case CreditNoteChanged = 'credit-note.changed';
    case CreditNoteDeleted = 'credit-note.deleted';
    case CreditNoteStatusChanged = 'credit-note.status.changed';
    case DeliveryNoteCreated = 'delivery-note.created';
    case DeliveryNoteChanged = 'delivery-note.changed';
    case DeliveryNoteDeleted = 'delivery-note.deleted';
    case DeliveryNoteStatusChanged = 'delivery-note.status.changed';
    case DownPaymentInvoiceCreated = 'down-payment-invoice.created';
    case DownPaymentInvoiceChanged = 'down-payment-invoice.changed';
    case DownPaymentInvoiceDeleted = 'down-payment-invoice.deleted';
    case DownPaymentInvoiceStatusChanged = 'down-payment-invoice.status.changed';
    case DunningCreated = 'dunning.created';
    case DunningChanged = 'dunning.changed';
    case DunningDeleted = 'dunning.deleted';
    case InvoiceCreated = 'invoice.created';
    case InvoiceChanged = 'invoice.changed';
    case InvoiceDeleted = 'invoice.deleted';
    case InvoiceStatusChanged = 'invoice.status.changed';
    case OrderConfirmationCreated = 'order-confirmation.created';
    case OrderConfirmationChanged = 'order-confirmation.changed';
    case OrderConfirmationDeleted = 'order-confirmation.deleted';
    case OrderConfirmationStatusChanged = 'order-confirmation.status.changed';
    case PaymentChanged = 'payment.changed';
    case QuotationCreated = 'quotation.created';
    case QuotationChanged = 'quotation.changed';
    case QuotationDeleted = 'quotation.deleted';
    case QuotationStatusChanged = 'quotation.status.changed';
    case RecurringTemplateCreated = 'recurring-template.created';
    case RecurringTemplateChanged = 'recurring-template.changed';
    case RecurringTemplateDeleted = 'recurring-template.deleted';
    case TokenRevoked = 'token.revoked';
    case VoucherCreated = 'voucher.created';
    case VoucherChanged = 'voucher.changed';
    case VoucherDeleted = 'voucher.deleted';
    case VoucherStatusChanged = 'voucher.status.changed';
}

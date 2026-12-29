<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice;

use KirchDev\LexwareOffice\Resources\Articles;
use KirchDev\LexwareOffice\Resources\Contacts;
use KirchDev\LexwareOffice\Resources\Countries;
use KirchDev\LexwareOffice\Resources\CreditNotes;
use KirchDev\LexwareOffice\Resources\DeliveryNotes;
use KirchDev\LexwareOffice\Resources\DownPaymentInvoices;
use KirchDev\LexwareOffice\Resources\Dunnings;
use KirchDev\LexwareOffice\Resources\EventSubscriptions;
use KirchDev\LexwareOffice\Resources\Files;
use KirchDev\LexwareOffice\Resources\Invoices;
use KirchDev\LexwareOffice\Resources\OrderConfirmations;
use KirchDev\LexwareOffice\Resources\PaymentConditions;
use KirchDev\LexwareOffice\Resources\Payments;
use KirchDev\LexwareOffice\Resources\PostingCategories;
use KirchDev\LexwareOffice\Resources\PrintLayouts;
use KirchDev\LexwareOffice\Resources\Profiles;
use KirchDev\LexwareOffice\Resources\Quotations;
use KirchDev\LexwareOffice\Resources\RecurringTemplates;
use KirchDev\LexwareOffice\Resources\Voucherlist;
use KirchDev\LexwareOffice\Resources\Vouchers;
use KirchDev\LexwareOffice\Support\Transport;

final readonly class Client
{
    public function __construct(private Transport $http) {}

    public function articles(): Articles
    {
        return new Articles($this->http);
    }

    public function contacts(): Contacts
    {
        return new Contacts($this->http);
    }

    public function invoices(): Invoices
    {
        return new Invoices($this->http);
    }

    public function creditNotes(): CreditNotes
    {
        return new CreditNotes($this->http);
    }

    public function quotations(): Quotations
    {
        return new Quotations($this->http);
    }

    public function files(): Files
    {
        return new Files($this->http);
    }

    public function orderConfirmations(): OrderConfirmations
    {
        return new OrderConfirmations($this->http);
    }

    public function deliveryNotes(): DeliveryNotes
    {
        return new DeliveryNotes($this->http);
    }

    public function downPaymentInvoices(): DownPaymentInvoices
    {
        return new DownPaymentInvoices($this->http);
    }

    public function dunnings(): Dunnings
    {
        return new Dunnings($this->http);
    }

    public function recurringTemplates(): RecurringTemplates
    {
        return new RecurringTemplates($this->http);
    }

    public function voucherlist(): Voucherlist
    {
        return new Voucherlist($this->http);
    }

    public function vouchers(): Vouchers
    {
        return new Vouchers($this->http);
    }

    public function payments(): Payments
    {
        return new Payments($this->http);
    }

    public function paymentConditions(): PaymentConditions
    {
        return new PaymentConditions($this->http);
    }

    public function postingCategories(): PostingCategories
    {
        return new PostingCategories($this->http);
    }

    public function printLayouts(): PrintLayouts
    {
        return new PrintLayouts($this->http);
    }

    public function countries(): Countries
    {
        return new Countries($this->http);
    }

    public function profile(): Profiles
    {
        return new Profiles($this->http);
    }

    public function eventSubscriptions(): EventSubscriptions
    {
        return new EventSubscriptions($this->http);
    }
}

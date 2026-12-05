<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice;

use KirchDev\LexwareOffice\Resources\Articles;
use KirchDev\LexwareOffice\Resources\Contacts;
use KirchDev\LexwareOffice\Resources\CreditNotes;
use KirchDev\LexwareOffice\Resources\EventSubscriptions;
use KirchDev\LexwareOffice\Resources\Files;
use KirchDev\LexwareOffice\Resources\Invoices;
use KirchDev\LexwareOffice\Resources\Quotations;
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

    public function eventSubscriptions(): EventSubscriptions
    {
        return new EventSubscriptions($this->http);
    }
}

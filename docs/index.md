---
title: Documentation
description: Guides for integrating the Lexware Office API with Laravel.
navigation: false
---

Install the client and create your first contact using the [quick start](https://github.com/kirchDev/laravel-lexware-office#-quick-start).

Workers sharing an API key share a pacing counter for each Unix second. Each counter has a two-second TTL. The client checks the original pacing deadline before every cache operation. If the counter expires or the second changes between initialization and increment, the client tries the current window within that deadline. Custom and failover stores must preserve expiry even when an increment reaches an expired key. [Pacing contract](https://github.com/kirchDev/laravel-lexware-office/blob/dev/CONVENTIONS.md#shared-fixed-window-pacing)

::page-cards
::

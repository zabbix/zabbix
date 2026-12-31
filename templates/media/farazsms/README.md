# Faraz SMS webhook

## Overview

This guide describes how to integrate a Zabbix installation with [Faraz SMS](https://farazsms.com) using the Faraz SMS REST API (`https://api.farazsms.com`) and the Zabbix webhook feature. This guide provides instructions on setting up a media type, a user, and an action in Zabbix.

## Requirements

Zabbix version: 8.2 and higher.

## Parameters

After importing the webhook, you can configure it using webhook parameters.

### Configurable parameters

The configurable parameters are intended to be changed according to the webhook setup as well as the user's preferences and environment.

|Name|Value|Description|
|----|-----|-----------|
|api_key|\<PLACE API KEY\>|Your Faraz SMS API key sent in the `Api-Key` request header.|
|api_url|https://api.farazsms.com/ws/v1/sms/simple|Faraz SMS simple SMS endpoint URL.|
|line_number|\<PLACE LINE NUMBER\>|Your Faraz SMS sender line number (e.g. `+983000505`).|
|number_format|english|Digit format for the SMS payload (`english` or `persian`).|
|tls_verify|\{$HTTP\.TLS\.VERIFY:"Faraz SMS"\}|TLS certificate verification for HTTP requests: "none" - disabled, "peer" - verify the certificate chain and expiration, "full" - full verification. Any other value enables full verification. To override the setting for this media type only, define the global macro with the context "Faraz SMS", e.g. `{$HTTP.TLS.VERIFY:"Faraz SMS"}`.|

### Internal parameters

Internal parameters are reserved for predefined macros that are not meant to be changed.

|Name|Value|Description|
|----|-----|-----------|
|send_to|\{ALERT\.SENDTO\}|'Send to' value from user media configuration. Supports a single mobile number or comma-separated mobile numbers.|
|text|\{ALERT\.MESSAGE\}|'Default message' value from action configuration.|

> Please be aware that each webhook supports an HTTP proxy. To use this feature, add a new media type parameter with the name `http_proxy` and set its value to the proxy URL.

## Service setup

1. Sign in to your [Faraz SMS](https://farazsms.com) account and generate an API key.
2. Note your active sender line number. See the [Faraz SMS API documentation](https://docs.farazsms.com) for details.

## Zabbix configuration

1. In the *Alerts > Media types* section, import [media_farazsms.yaml](media_farazsms.yaml).
2. Open the newly added **Faraz SMS** media type and replace all *&lt;PLACEHOLDERS&gt;* with your values:
   - **api_key** - your Faraz SMS API key.
   - **line_number** - your Faraz SMS sender line number.
3. Enable the **Faraz SMS** media type and click *Update*.
4. Create a **Zabbix user** or edit an existing user, then add **Media** with the **Faraz SMS** media type.
   Set the **Send to** field to one or more recipient mobile numbers (comma-separated for multiple recipients, e.g. `+989120000000` or `+989120000000,+989120000001`).
5. Configure an alert action in *Alerts > Actions* to send notifications to that user via **Faraz SMS**.

## Feedback

Please report any issues with the media type at [`https://support.zabbix.com`](https://support.zabbix.com).

You can also provide feedback, discuss the media type, or ask for help at [`ZABBIX forums`](https://www.zabbix.com/forum/zabbix-suggestions-and-feedback).

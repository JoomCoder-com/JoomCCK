# Third-party integrations: keep, replace or drop

State of 25 December 2026. Question: which of the six old integrations still make sense?

**Decided on 25 December 2026:** version 7 needs Joomla 6 or later. It gets a new J2Commerce field and a new RSComments adapter, and keeps
Quick2Cart when it passes a test. VK, Robokassa and 2Checkout are not taken over. Payments start with PayPal and Stripe only.

"Verified" means it was read on the vendor's own page, in an official text or in public source code. No integration was tested on a live Joomla site, and no test payment was made. Facts about sanctions are given with their source. This is not legal advice.

| Integration | State today | Joomla 4.4 / 5 / 6 | Proposal | Reason |
|---|---|---|---|---|
| J2Store | Continued as J2Commerce. J2Store 4 is in maintenance mode, J2Commerce 6 is the active product | J2Store 4: yes / yes / yes, with the Backward Compatibility plugin on 5 and 6. J2Commerce 6: no / no / yes | **Replace** (new J2Commerce 6 field, Joomla 6 only) | The old classes and tables do not exist in J2Commerce 6, so the old field cannot be ported |
| Quick2Cart | Alive but slow: one release in 2026 | 5.1.0: yes / yes / no. 6.0.0: Joomla 6 | **Keep**, on condition of a test with the paid package | The vendor supports all three Joomla versions and still documents the use with CCKs |
| RSComments! | Alive, three releases in 2026 | yes / yes / yes | **Keep** (rewrite the small adapter) | The tag for other components is still documented, but the old adapter shows nothing because of a wrong class name |
| VK comments | The widget still exists. VK is on the EU sanctions list since 13 July 2026 | Not tied to a Joomla version | **Drop** | The EU froze VK's funds and economic resources and forbids making any available to it |
| Robokassa | Alive, the old payment form is still documented | Not tied to a Joomla version | **Drop** | The Russian contract accepts only merchants founded and registered in Russia |
| 2Checkout (Verifone) | The service is alive, the MD5 method is retired | Not tied to a Joomla version | **Drop** the old gateway. Write a new one only if customers ask | Verifone ended MD5 in two stages, on 15 August 2024 and 30 June 2025 |

## 1. J2Store

**What the old field used.** It loaded the FOF 2 library (`F0FTable`, `F0FModel`, `F0FDispatcher`, `F0FInput`) and the classes `J2Store`, `J2StoreTable` and `J2StoreModel`. It stored products in `#__j2store_products` with `product_source = com_joomcck`. The field was already removed from the JoomCCK package in November 2026. Three J2Store events and a delete hook are still in the JoomCCK system plugin.

**Facts, verified**

- J2Store was forked in 2024 and is now made by J2Commerce, LLC. The old `J2Store4/j2store4` repository is archived. Sources: [Joomla Magazine, November 2024](https://magazine.joomla.org/all-issues/november-2024/j2store-joomla-shopping-extension-will-be-continued), [GitHub, old repository](https://github.com/J2Store4/j2store4), [GitHub, fork](https://github.com/j2commerce/j2cart).
- J2Store 4 (also called J2Commerce 4): latest version 4.1.11 of 10 October 2026. The vendor says: "J2Store 4 gets no new features, but security updates and bug fixes continue." Sources, read 25 December 2026: [J2Store 4 download](https://www.j2commerce.com/download/j2store-4), [downloads](https://www.j2commerce.com/download).
- J2Commerce 6: latest version 6.7.0. The page gives the date as 12/09/2026, read here as 9 December 2026. It needs Joomla 6 and PHP 8.3. Source: [downloads](https://www.j2commerce.com/download).
- Joomla versions, from the [Joomla Extensions Directory](https://extensions.joomla.org/extension/j2commerce/) (updated 3 November 2026): "6.x supports Joomla 6 - no restrictions". "4.1.x supports Joomla 5 and 6 - The Backward Compatibility plugin must be enabled (all options)". "4.0.x supports Joomla 4 and 5 - The Backward Compatibility plugin must be enabled for Joomla 5 only (all options)".
- J2Store 4 still has the old classes, tables and events. This was checked in the [public code](https://github.com/j2commerce/j2cart), which is at 4.1.0 and so older than 4.1.11.
- J2Commerce 6 has none of them. It replaces FOF 2 with Joomla's own MVC, renames the tables to `#__j2commerce_*` and the events to `onJ2Commerce*`. Sources: [function reference](https://docs.j2commerce.com/developer/getting-started/j2store-j2commerce-functions), [database reference](https://docs.j2commerce.com/developer/getting-started/database-schema-reference), [code](https://github.com/j2commerce/j2commerce).
- J2Commerce 6 still has the columns `product_source` and `product_source_id`. But it reads the title, text and link of a product only from Joomla articles. The code says: "Only support com_content for now". Source: [ProductHelper.php, 25 December 2026](https://github.com/j2commerce/j2commerce/blob/f7edb31bb3388a0cd9fa1878dfa4786035de4697/administrator/components/com_j2commerce/src/Helper/ProductHelper.php#L1160).

**What the new field could do.** Let the author choose an existing J2Commerce product, store its ID, and show its price and cart button. J2Commerce has a content tag for this, `{j2commerce}`, that starts with the product ID. This avoids a record acting as a product, which J2Commerce 6 does not fully support.

**Not verified**

- Whether the J2Commerce migration tool copies products whose source is a JoomCCK record. Its [documentation](https://docs.j2commerce.com/v6/migration-tools/plg_j2commercemigrator_j2commerce4) speaks only of articles. From the code, such a product would have no title in J2Commerce 6.

**What a customer can do today**

- On Joomla 4.4 or 5: stay on J2Store 4 and keep it updated. The installed field files stay on the site.
- Before a move to Joomla 6: test on a copy of the site. J2Store 4.1.x runs there only with the Backward Compatibility plugin.
- For J2Commerce 6: plan to connect the products to records again.

## 2. Quick2Cart (Techjoomla)

**What the old field uses.** It loads `components/com_quick2cart/helper.php` and calls three methods of `comquick2cartHelper`: `getViewpath`, `saveProduct` and `getBuynow`. It also checks that a file of the Quick2Cart content plugin exists.

**Facts, verified**

- Latest version 6.0.0 of 8 January 2026. The only changelog entry is "Updated to Joomla 6 compatible". Compatibility: "Joomla v6.x", "PHP v8.3.x". Source: [6.0.0 release notes](https://techjoomla.com/component/rdsubs/file/pkg-quick2cart-v6-0-0-96cbeda9-zip).
- Version 5.1.0 of 2 July 2025 is for "Joomla v3.9.28, v3.10.x, v4.x, v5.x". Source: [5.1.0 release notes](https://techjoomla.com/component/rdsubs/file/pkg-quick2cart-v5-1-0-32b12fa4).
- Nothing newer than 6.0.0 is on the [download page](https://techjoomla.com/downloads/quick2cart) (read 25 December 2026). Earlier releases were in April 2024, September 2024, March 2025 and July 2025.
- The vendor's information is partly out of date. The [product page](https://techjoomla.com/quick2cart) shows 5.0.2. The [Joomla Extensions Directory](https://extensions.joomla.org/extension/quick2cart/) shows 5.1.0 for Joomla 3, 4 and 5, updated 15 July 2025.
- The use with CCKs is still documented, and the page still names Cobalt, the earlier name of JoomCCK. Source: [Quick2Cart with CCKs](https://techjoomla.com/documentation/quick2cart/quick-start-for-using-quick2cart-with-ccks-like-joomla-content-zoo-k2-a-flexi-content) (no date on the page).
- One user review of 21 March 2026 in the directory calls the Joomla 5 version very buggy. This is one opinion, not a measurement.

**Not verified**

- Whether `comquick2cartHelper` and its three methods are unchanged in 5.1.0 and 6.0.0. The package is paid and its code is not public. This is the condition for "keep".
- Whether the old field can save a product today. Its save code loads the Quick2Cart helper only when the helper is already loaded, so it may depend on another plugin.

**Advice for the rewrite.** Test with the paid 5.1.0 and 6.0.0 packages first. If the three methods are gone, or if no customer uses the field, drop it.

**What a customer can do today**

- Use Quick2Cart 5.1.0 on Joomla 4.4 or 5, and 6.0.0 on Joomla 6.
- Test saving a product and one order on a copy of the site before any upgrade.

## 3. RSComments! (RSJoomla!)

**What the old adapter does.** It returns the tag `{rscomments option="com_joomcck" id="RECORD_ID"}`. RSComments! then replaces the tag with the comment form.

**Facts, verified**

- Latest version 1.14.6 of 5 October 2026. Version 1.14.2 of 10 October 2025 says: "Added - Joomla! 6.x compatibility." Source: [changelog](https://www.rsjoomla.com/support/documentation/rscomments/changelog.html).
- The [product page](https://www.rsjoomla.com/joomla-extensions/joomla-comments.html) lists Joomla 3, 4, 5 and 6. So does the [Joomla Extensions Directory](https://extensions.joomla.org/extension/rscomments/) (updated 5 October 2026). Neither names 4.4 separately.
- The way of embedding is still documented for "a third party component": `{rscomments option="com_componentname" id="unique_id"}`. There is also a tag for the number of comments: `{rscomments_no option="com_componentname" id="unique_id"}`. Source: [RSComments! documentation](https://www.rsjoomla.com/support/documentation/rscomments/frequently-asked-questions-/how-can-i-enable-comments-on-a-page-.html) (no date on the page).
- The old adapter does not work. JoomCCK looks for the class `JoomcckCommentsRscomment`, but the file declares `JoomcckCommentsRscomments`. JoomCCK then uses an empty provider and shows no comments. The loader was run on its own to confirm this.

**Advice for the rewrite.** Keep it. Fix the class name, keep the same `option` and `id` values, and use the second tag to show the number of comments. The old adapter always reported 0.

**Not verified**

- The result on a page with RSComments! installed. The extension is paid.

**What a customer can do today**

- Update RSComments! to 1.14.6.
- Until JoomCCK is fixed, place the tag by hand in the record template, with the record ID.

## 4. VK comments

**What the old adapter does.** It loads `//userapi.com/js/api/openapi.js`, calls `VK.init` with an app ID and `onlyWidgets: true`, then calls `VK.Widgets.Comments` with `width`, `limit`, `pageUrl` and the record ID.

**Facts, verified**

- The widget is still documented with the same calls and options. The script address is now `https://vk.ru/js/api/openapi.js`. No end date is given. Source: [VK developer documentation](https://dev.vk.ru/en/widgets/comments) (no date, read 25 December 2026).
- The old script address still redirects to the current script, and that script still contains the comments widget (checked 25 December 2026).
- The EU put "VK (previously known as Mail.ru group, VK Company Limited)" on its sanctions list on 13 July 2026. The entry names the website VKontakte. Sources: [Implementing Regulation (EU) 2026/1708](https://eur-lex.europa.eu/eli/reg_impl/2026/1708/oj/eng), [Decision (CFSP) 2026/1709](https://eur-lex.europa.eu/eli/dec/2026/1709/oj/eng).
- The effect is in Article 6 of [Regulation (EU) 2024/1485](https://eur-lex.europa.eu/eli/reg/2024/1485/oj/eng): the funds and economic resources of listed entities are frozen, and "No funds or economic resources shall be made available, directly or indirectly, to or for the benefit of" them.
- Ukraine also lists the company. Source: [OpenSanctions](https://www.opensanctions.org/entities/NK-FENs6DchkjSfqUxYEzkw4f/).

**Not verified**

- Whether showing the free widget is itself covered by the EU rules. The text does not name widgets. This is a question for a lawyer.
- Whether the widget still loads and accepts comments on a real site. It needs a VK app ID.

**What a customer can do today**

- Choose another comment provider, for example the built-in JoomCCK comments.
- The old comments are stored at VK and not in Joomla, so they do not move with the site. Save the important ones first.

## 5. Robokassa

**What the old gateway does.** It sends a form to `https://auth.robokassa.ru/Merchant/Index.aspx` with an MD5 signature. It checks the answer with password 2 and replies `OK` and the invoice number.

**Facts, verified**

- The service is alive. Its [documentation changelog](https://docs.robokassa.ru/ru/changelog) has entries up to 10 December 2026.
- The form address, the order of the signature and the `OK` answer are still documented. MD5 is still the default method. Sources: [payment page](https://docs.robokassa.ru/ru/pay-interface), [notifications](https://docs.robokassa.ru/ru/notifications-and-redirects) (read 25 December 2026).
- Small differences: the description field is now `Description` (the old code sends `InvDesc`), and own fields must start with `Shp_` (the old code uses `shp` without the underscore).
- The old settings offer US dollars, but the code never sends a currency. The payment page documentation has no separate field for the currency of the amount.
- The Russian contract defines the merchant as a "Resident" that sells in Russian roubles. A resident is founded under Russian law and registered in Russia. Source: [contract, version 29.0, valid from 1 December 2026](https://docs.robokassa.ru/media/1285/dogovor_robokassa.pdf) (in Russian). EU and US companies do not meet this.
- A separate company in Kazakhstan can accept foreign merchants from a list of countries, with payout in tenge. Source: [Kazakhstan contract, version 7.0, valid from 15 December 2022](https://docs.robokassa.ru/media/1496/dogovor_oferta_kz.pdf) (in Russian).
- No sanctions entry for Robokassa was found. [OpenSanctions](https://www.opensanctions.org/search/?q=robokassa) had no match for the name in Latin or Cyrillic letters, or for the tax number (25 December 2026).
- Since 25 January 2026, companies established in the EU and operating outside Russia may not connect to Russian systems with a financial messaging function, "including the Fast Payment System (SBP) and Mir". Source: [Regulation (EU) 2025/2033, new Article 5ac of Regulation 833/2014](https://eur-lex.europa.eu/eli/reg/2025/2033/oj/eng). Robokassa offers payment by SBP.

**Not verified**

- Which countries are on the Kazakhstan list, and whether an EU or US company is accepted there.
- Whether using Robokassa from the EU counts as "connecting" to SBP or Mir. This is a legal question.
- Whether Robokassa still accepts the old field names. No payment was made.

**What a customer can do today**

- A merchant in Russia can stay on the current JoomCCK version for now, or use one of Robokassa's [own modules](https://docs.robokassa.ru/ru/widgets-modules-sdk) with a shop extension.
- All others should use another payment provider.

## 6. 2Checkout (Verifone)

**What the old gateway does.** It sends a form to `https://www.2checkout.com/2co/buyer/purchase` with old field names such as `sid`, `total`, `cart_order_id`, `c_prod` and `id_type`. It checks the answer with an MD5 key.

**Facts, verified**

- The service is alive. The latest [release notes](https://docs.2checkout.com/release-notes) found are of 20 September 2026.
- Verifone says: "We will stop supporting the MD5 algorithm on our platform". The first stage ended on 15 August 2024 (API, webhooks, cart integrations, buy links). The second ended on 30 June 2025, and it includes the Instant Notification Service. Source: [upgrade from MD5 to SHA2/SHA3](https://docs.2checkout.com/2checkout-apis/2checkout-apis/security-algorithms/upgrade-from-md5-to-sha2-sha3-algorithm).
- Verifone still describes a "legacy checkout" form, but with another address (`https://www.2checkout.com/checkout/purchase`) and newer field names (`mode=2CO`, `li_0_name`, `li_0_price`). Source: [sandbox transition guide](https://docs.2checkout.com/2checkout-apis/2checkout-apis/transition-guides/transition-guide-for-2co-sandbox) (no date on the page).
- The current method is ConvertPlus, with links and return addresses signed with HMAC SHA-256. It is "available to all 2Checkout accounts". Sources: [ConvertPlus](https://docs.2checkout.com/shopping-carts/convertplus/2checkout-convertplus), [signature check](https://docs.2checkout.com/shopping-carts/convertplus/signature-validation-for-return-url-via-convertplus).
- 2Checkout is "available in most countries". The list of countries refused for some account types names no EU member state and not the mainland US. It does name some overseas regions, such as Guadeloupe, French Guiana and Reunion. Source: [help and FAQs](https://docs.2checkout.com/get-started/getting-started/help-and-faqs).

**Not verified**

- Whether the old address `2co/buyer/purchase` still accepts payments. It was not in the current documentation pages that were read. A plain request got a bot protection page, so nothing can be concluded from it.
- Whether the MD5 key on the return page of the legacy checkout is still sent. The MD5 page does not name it.
- Whether new accounts can still use the legacy checkout. J2Commerce writes that Verifone "has closed new merchant onboarding for 2CO accounts" ([page checked by them on 17 November 2026](https://docs.j2commerce.com/v6/payment-methods/2checkout)). No Verifone page confirms this.

**Advice for the rewrite.** Do not port the old code. If paying customers ask for 2Checkout, write a new gateway with ConvertPlus links signed on the server and SHA-256 or SHA-3 notifications.

**What a customer can do today**

- Make a test order now and check that the sale is recorded in JoomCCK.
- If it fails, use a ConvertPlus link from the 2Checkout control panel, or change to PayPal in the payment field.

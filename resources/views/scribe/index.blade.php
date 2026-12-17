<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta content="IE=edge,chrome=1" http-equiv="X-UA-Compatible">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Digimone API Documentation</title>

    <link href="https://fonts.googleapis.com/css?family=Open+Sans&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset("/vendor/scribe/css/theme-default.style.css") }}" media="screen">
    <link rel="stylesheet" href="{{ asset("/vendor/scribe/css/theme-default.print.css") }}" media="print">

    <script src="https://cdn.jsdelivr.net/npm/lodash@4.17.10/lodash.min.js"></script>

    <link rel="stylesheet"
          href="https://unpkg.com/@highlightjs/cdn-assets@11.6.0/styles/obsidian.min.css">
    <script src="https://unpkg.com/@highlightjs/cdn-assets@11.6.0/highlight.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jets/0.14.1/jets.min.js"></script>

    <style id="language-style">
        /* starts out as display none and is replaced with js later  */
                    body .content .bash-example code { display: none; }
                    body .content .javascript-example code { display: none; }
            </style>

    <script>
        var tryItOutBaseUrl = "http://localhost:8000";
        var useCsrf = Boolean();
        var csrfUrl = "/sanctum/csrf-cookie";
    </script>
    <script src="{{ asset("/vendor/scribe/js/tryitout-5.11.0.js") }}"></script>

    <script src="{{ asset("/vendor/scribe/js/theme-default-5.11.0.js") }}"></script>

</head>

<body data-languages="[&quot;bash&quot;,&quot;javascript&quot;]">

<a href="#" id="nav-button">
    <span>
        MENU
        <img src="{{ asset("/vendor/scribe/images/navbar.png") }}" alt="navbar-image"/>
    </span>
</a>
<div class="tocify-wrapper">
    
            <div class="lang-selector">
                                            <button type="button" class="lang-button" data-language-name="bash">bash</button>
                                            <button type="button" class="lang-button" data-language-name="javascript">javascript</button>
                    </div>
    
    <div class="search">
        <input type="text" class="search" id="input-search" placeholder="Search">
    </div>

    <div id="toc">
                    <ul id="tocify-header-introduction" class="tocify-header">
                <li class="tocify-item level-1" data-unique="introduction">
                    <a href="#introduction">Introduction</a>
                </li>
                            </ul>
                    <ul id="tocify-header-authenticating-requests" class="tocify-header">
                <li class="tocify-item level-1" data-unique="authenticating-requests">
                    <a href="#authenticating-requests">Authenticating requests</a>
                </li>
                            </ul>
                    <ul id="tocify-header-manajemen-transaksi-akun" class="tocify-header">
                <li class="tocify-item level-1" data-unique="manajemen-transaksi-akun">
                    <a href="#manajemen-transaksi-akun">Manajemen Transaksi Akun</a>
                </li>
                                    <ul id="tocify-subheader-manajemen-transaksi-akun" class="tocify-subheader">
                                                    <li class="tocify-item level-2" data-unique="manajemen-transaksi-akun-GETapi-account-transactions">
                                <a href="#manajemen-transaksi-akun-GETapi-account-transactions">Ambil Daftar Mutasi Bank</a>
                            </li>
                                                                                <li class="tocify-item level-2" data-unique="manajemen-transaksi-akun-GETapi-account-transactions-unmatched-count">
                                <a href="#manajemen-transaksi-akun-GETapi-account-transactions-unmatched-count">Hitung Mutasi Belum Dicocokkan</a>
                            </li>
                                                                                <li class="tocify-item level-2" data-unique="manajemen-transaksi-akun-POSTapi-account-transactions-reconciliation-match">
                                <a href="#manajemen-transaksi-akun-POSTapi-account-transactions-reconciliation-match">Proses Rekonsiliasi & Auto Workflow Receipt</a>
                            </li>
                                                                                <li class="tocify-item level-2" data-unique="manajemen-transaksi-akun-GETapi-account-transactions--id-">
                                <a href="#manajemen-transaksi-akun-GETapi-account-transactions--id-">Ambil Detail Mutasi Bank</a>
                            </li>
                                                                                <li class="tocify-item level-2" data-unique="manajemen-transaksi-akun-PATCHapi-account-transactions--id-">
                                <a href="#manajemen-transaksi-akun-PATCHapi-account-transactions--id-">Update Mutasi Bank</a>
                            </li>
                                                                                <li class="tocify-item level-2" data-unique="manajemen-transaksi-akun-PATCHapi-account-transactions-batch-update">
                                <a href="#manajemen-transaksi-akun-PATCHapi-account-transactions-batch-update">Batch Update Mutasi Bank (is_matched = true)</a>
                            </li>
                                                                        </ul>
                            </ul>
            </div>

    <ul class="toc-footer" id="toc-footer">
                    <li style="padding-bottom: 5px;"><a href="{{ route("scribe.postman") }}">View Postman collection</a></li>
                            <li style="padding-bottom: 5px;"><a href="{{ route("scribe.openapi") }}">View OpenAPI spec</a></li>
                <li><a href="http://github.com/knuckleswtf/scribe">Documentation powered by Scribe ✍</a></li>
    </ul>

    <ul class="toc-footer" id="last-updated">
        <li>Last updated: December 17, 2026</li>
    </ul>
</div>

<div class="page-wrapper">
    <div class="dark-box"></div>
    <div class="content">
        <h1 id="introduction">Introduction</h1>
<aside>
    <strong>Base URL</strong>: <code>http://localhost:8000</code>
</aside>
<pre><code>This documentation aims to provide all the information you need to work with our API.

&lt;aside&gt;As you scroll, you'll see code examples for working with the API in different programming languages in the dark area to the right (or as part of the content on mobile).
You can switch the language used with the tabs at the top right (or from the nav menu at the top left on mobile).&lt;/aside&gt;</code></pre>

        <h1 id="authenticating-requests">Authenticating requests</h1>
<p>This API is not authenticated.</p>

        <h1 id="manajemen-transaksi-akun">Manajemen Transaksi Akun</h1>

    <p>Endpoint untuk mengelola dan melihat data transaksi akun serta proses rekonsiliasi.</p>

                                <h2 id="manajemen-transaksi-akun-GETapi-account-transactions">Ambil Daftar Mutasi Bank</h2>

<p>
</p>

<p>Menampilkan data mutasi bank yang belum dicocokkan (is_matched = false)
dengan opsi filter berdasarkan kode bank, nomor rekening bank, jenis
transaksi, dan rentang tanggal transaksi. Filter bank diambil dari relasi
polimorfik ke master rekening bank (<code>bank_accounts</code>).</p>

<span id="example-requests-GETapi-account-transactions">
<blockquote>Example request:</blockquote>


<div class="bash-example">
    <pre><code class="language-bash">curl --request GET \
    --get "http://localhost:8000/api/account-transactions?is_matched=false&amp;bank_code=0002&amp;account_number=1234567890&amp;transaction_type=PHP&amp;start_date=2026-01-01&amp;end_date=2026-01-02" \
    --header "Content-Type: application/json" \
    --header "Accept: application/json"</code></pre></div>


<div class="javascript-example">
    <pre><code class="language-javascript">const url = new URL(
    "http://localhost:8000/api/account-transactions"
);

const params = {
    "is_matched": "false",
    "bank_code": "0002",
    "account_number": "1234567890",
    "transaction_type": "PHP",
    "start_date": "2026-01-01",
    "end_date": "2026-01-02",
};
Object.keys(params)
    .forEach(key =&gt; url.searchParams.append(key, params[key]));

const headers = {
    "Content-Type": "application/json",
    "Accept": "application/json",
};


fetch(url, {
    method: "GET",
    headers,
}).then(response =&gt; response.json());</code></pre></div>

</span>

<span id="example-responses-GETapi-account-transactions">
            <blockquote>
            <p>Example response (200):</p>
        </blockquote>
                <pre>

<code class="language-json" style="max-height: 300px;">{
    &quot;status&quot;: true,
    &quot;message&quot;: &quot;Data mutasi bank berhasil diambil.&quot;,
    &quot;filters&quot;: {
        &quot;is_matched&quot;: null,
        &quot;bank_code&quot;: null,
        &quot;account_number&quot;: null,
        &quot;transaction_type&quot;: &quot;PHP&quot;,
        &quot;start_date&quot;: null,
        &quot;end_date&quot;: null
    },
    &quot;total_records&quot;: 50,
    &quot;data&quot;: [
        {
            &quot;id&quot;: 68,
            &quot;accountable_type&quot;: &quot;App\\Models\\BankAccount&quot;,
            &quot;accountable_id&quot;: 6,
            &quot;transaction_types&quot;: 1,
            &quot;debit&quot;: &quot;100000.00&quot;,
            &quot;credit&quot;: &quot;0.00&quot;,
            &quot;transaction_date&quot;: &quot;2026-10-03&quot;,
            &quot;transaction_time&quot;: &quot;12:30:00&quot;,
            &quot;description&quot;: &quot;test 3&quot;,
            &quot;reference&quot;: &quot;123&quot;,
            &quot;fee_amount&quot;: &quot;0.00&quot;,
            &quot;is_matched&quot;: false,
            &quot;created_at&quot;: &quot;2026-11-04&quot;,
            &quot;updated_at&quot;: &quot;2026-11-04&quot;,
            &quot;deleted_at&quot;: null,
            &quot;bank_account_id&quot;: 6,
            &quot;bank_code&quot;: &quot;BS-BCA-999&quot;,
            &quot;bank_name&quot;: &quot;BCA Syariah&quot;,
            &quot;account_number&quot;: &quot;480888999&quot;,
            &quot;transaction_type_code&quot;: &quot;PHP&quot;,
            &quot;transaction_type_name&quot;: &quot;PHP&quot;
        },
        {
            &quot;id&quot;: 71,
            &quot;accountable_type&quot;: &quot;App\\Models\\BankAccount&quot;,
            &quot;accountable_id&quot;: 18,
            &quot;transaction_types&quot;: 1,
            &quot;debit&quot;: &quot;100000.00&quot;,
            &quot;credit&quot;: &quot;0.00&quot;,
            &quot;transaction_date&quot;: &quot;2026-10-06&quot;,
            &quot;transaction_time&quot;: null,
            &quot;description&quot;: &quot;test 6&quot;,
            &quot;reference&quot;: &quot;123&quot;,
            &quot;fee_amount&quot;: &quot;0.00&quot;,
            &quot;is_matched&quot;: false,
            &quot;created_at&quot;: &quot;2026-11-04&quot;,
            &quot;updated_at&quot;: &quot;2026-11-04&quot;,
            &quot;deleted_at&quot;: null,
            &quot;bank_account_id&quot;: 18,
            &quot;bank_code&quot;: &quot;BK-BRI-301&quot;,
            &quot;bank_name&quot;: &quot;BRI &quot;,
            &quot;account_number&quot;: &quot;009701001602301&quot;,
            &quot;transaction_type_code&quot;: &quot;PHP&quot;,
            &quot;transaction_type_name&quot;: &quot;PHP&quot;
        }
    ]
}</code>
 </pre>
    </span>
<span id="execution-results-GETapi-account-transactions" hidden>
    <blockquote>Received response<span
                id="execution-response-status-GETapi-account-transactions"></span>:
    </blockquote>
    <pre class="json"><code id="execution-response-content-GETapi-account-transactions"
      data-empty-response-text="<Empty response>" style="max-height: 400px;"></code></pre>
</span>
<span id="execution-error-GETapi-account-transactions" hidden>
    <blockquote>Request failed with error:</blockquote>
    <pre><code id="execution-error-message-GETapi-account-transactions">

Tip: Check that you&#039;re properly connected to the network.
If you&#039;re a maintainer of ths API, verify that your API is running and you&#039;ve enabled CORS.
You can check the Dev Tools console for debugging information.</code></pre>
</span>
<form id="form-GETapi-account-transactions" data-method="GET"
      data-path="api/account-transactions"
      data-authed="0"
      data-hasfiles="0"
      data-isarraybody="0"
      autocomplete="off"
      onsubmit="event.preventDefault(); executeTryOut('GETapi-account-transactions', this);">
    <h3>
        Request&nbsp;&nbsp;&nbsp;
                    <button type="button"
                    style="background-color: #8fbcd4; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-tryout-GETapi-account-transactions"
                    onclick="tryItOut('GETapi-account-transactions');">Try it out ⚡
            </button>
            <button type="button"
                    style="background-color: #c97a7e; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-canceltryout-GETapi-account-transactions"
                    onclick="cancelTryOut('GETapi-account-transactions');" hidden>Cancel 🛑
            </button>&nbsp;&nbsp;
            <button type="submit"
                    style="background-color: #6ac174; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-executetryout-GETapi-account-transactions"
                    data-initial-text="Send Request 💥"
                    data-loading-text="⏱ Sending..."
                    hidden>Send Request 💥
            </button>
            </h3>
            <p>
            <small class="badge badge-green">GET</small>
            <b><code>api/account-transactions</code></b>
        </p>
                <h4 class="fancy-heading-panel"><b>Headers</b></h4>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Content-Type</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Content-Type"                data-endpoint="GETapi-account-transactions"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Accept</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Accept"                data-endpoint="GETapi-account-transactions"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                            <h4 class="fancy-heading-panel"><b>Query Parameters</b></h4>
                                    <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>is_matched</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="is_matched"                data-endpoint="GETapi-account-transactions"
               value="false"
               data-component="query">
    <br>
<p>Status penyesuaian (true atau false). Example: <code>false</code></p>
            </div>
                                    <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>bank_code</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="bank_code"                data-endpoint="GETapi-account-transactions"
               value="0002"
               data-component="query">
    <br>
<p>Kode bank pada master rekening bank (bank_accounts.bank_code). Example: <code>0002</code></p>
            </div>
                                    <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>account_number</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="account_number"                data-endpoint="GETapi-account-transactions"
               value="1234567890"
               data-component="query">
    <br>
<p>Nomor rekening bank pada master rekening (bank_accounts.account_number). Example: <code>1234567890</code></p>
            </div>
                                    <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>transaction_type</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="transaction_type"                data-endpoint="GETapi-account-transactions"
               value="PHP"
               data-component="query">
    <br>
<p>Kode jenis transaksi (transaction_types.type_code) atau ID jenis transaksi. Example: <code>PHP</code></p>
            </div>
                                    <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>start_date</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="start_date"                data-endpoint="GETapi-account-transactions"
               value="2026-01-01"
               data-component="query">
    <br>
<p>Tanggal awal transaksi dengan format YYYY-MM-DD. Example: <code>2026-01-01</code></p>
            </div>
                                    <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>end_date</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="end_date"                data-endpoint="GETapi-account-transactions"
               value="2026-01-02"
               data-component="query">
    <br>
<p>Tanggal akhir transaksi dengan format YYYY-MM-DD. Example: <code>2026-01-02</code></p>
            </div>
                </form>

                    <h2 id="manajemen-transaksi-akun-GETapi-account-transactions-unmatched-count">Hitung Mutasi Belum Dicocokkan</h2>

<p>
</p>

<p>Mengembalikan jumlah total data mutasi bank yang belum dicocokkan (is_matched = false).</p>

<span id="example-requests-GETapi-account-transactions-unmatched-count">
<blockquote>Example request:</blockquote>


<div class="bash-example">
    <pre><code class="language-bash">curl --request GET \
    --get "http://localhost:8000/api/account-transactions/unmatched-count" \
    --header "Content-Type: application/json" \
    --header "Accept: application/json"</code></pre></div>


<div class="javascript-example">
    <pre><code class="language-javascript">const url = new URL(
    "http://localhost:8000/api/account-transactions/unmatched-count"
);

const headers = {
    "Content-Type": "application/json",
    "Accept": "application/json",
};


fetch(url, {
    method: "GET",
    headers,
}).then(response =&gt; response.json());</code></pre></div>

</span>

<span id="example-responses-GETapi-account-transactions-unmatched-count">
            <blockquote>
            <p>Example response (200):</p>
        </blockquote>
                <pre>

<code class="language-json" style="max-height: 300px;">{
    &quot;success&quot;: true,
    &quot;message&quot;: &quot;Jumlah data mutasi bank yang belum dicocokkan berhasil diambil.&quot;,
    &quot;data&quot;: {
        &quot;total_unmatched&quot;: 3
    }
}</code>
 </pre>
    </span>
<span id="execution-results-GETapi-account-transactions-unmatched-count" hidden>
    <blockquote>Received response<span
                id="execution-response-status-GETapi-account-transactions-unmatched-count"></span>:
    </blockquote>
    <pre class="json"><code id="execution-response-content-GETapi-account-transactions-unmatched-count"
      data-empty-response-text="<Empty response>" style="max-height: 400px;"></code></pre>
</span>
<span id="execution-error-GETapi-account-transactions-unmatched-count" hidden>
    <blockquote>Request failed with error:</blockquote>
    <pre><code id="execution-error-message-GETapi-account-transactions-unmatched-count">

Tip: Check that you&#039;re properly connected to the network.
If you&#039;re a maintainer of ths API, verify that your API is running and you&#039;ve enabled CORS.
You can check the Dev Tools console for debugging information.</code></pre>
</span>
<form id="form-GETapi-account-transactions-unmatched-count" data-method="GET"
      data-path="api/account-transactions/unmatched-count"
      data-authed="0"
      data-hasfiles="0"
      data-isarraybody="0"
      autocomplete="off"
      onsubmit="event.preventDefault(); executeTryOut('GETapi-account-transactions-unmatched-count', this);">
    <h3>
        Request&nbsp;&nbsp;&nbsp;
                    <button type="button"
                    style="background-color: #8fbcd4; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-tryout-GETapi-account-transactions-unmatched-count"
                    onclick="tryItOut('GETapi-account-transactions-unmatched-count');">Try it out ⚡
            </button>
            <button type="button"
                    style="background-color: #c97a7e; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-canceltryout-GETapi-account-transactions-unmatched-count"
                    onclick="cancelTryOut('GETapi-account-transactions-unmatched-count');" hidden>Cancel 🛑
            </button>&nbsp;&nbsp;
            <button type="submit"
                    style="background-color: #6ac174; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-executetryout-GETapi-account-transactions-unmatched-count"
                    data-initial-text="Send Request 💥"
                    data-loading-text="⏱ Sending..."
                    hidden>Send Request 💥
            </button>
            </h3>
            <p>
            <small class="badge badge-green">GET</small>
            <b><code>api/account-transactions/unmatched-count</code></b>
        </p>
                <h4 class="fancy-heading-panel"><b>Headers</b></h4>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Content-Type</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Content-Type"                data-endpoint="GETapi-account-transactions-unmatched-count"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Accept</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Accept"                data-endpoint="GETapi-account-transactions-unmatched-count"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                        </form>

                    <h2 id="manajemen-transaksi-akun-POSTapi-account-transactions-reconciliation-match">Proses Rekonsiliasi &amp; Auto Workflow Receipt</h2>

<p>
</p>

<p>Membuat data penerimaan (Receipt + Receipt Detail) dari parameter yang
dikirim, mencocokkannya dengan mutasi bank yang dipilih, lalu menjalankan
workflow secara otomatis: pengajuan → rekonsiliasi (untuk transfer/fintech)
→ verifikasi → pengajuan persetujuan. Secara default berhenti pada status
<code>pending_approval</code>; kirim <code>auto_approve = true</code> untuk langsung <code>approved</code>.</p>
<p>Untuk transaksi tunai/barang (<code>cash</code>/<code>goods</code>), tahap rekonsiliasi bank
dilewati sehingga <code>account_transaction_ids</code> tidak diperlukan.</p>

<span id="example-requests-POSTapi-account-transactions-reconciliation-match">
<blockquote>Example request:</blockquote>


<div class="bash-example">
    <pre><code class="language-bash">curl --request POST \
    "http://localhost:8000/api/account-transactions/reconciliation-match" \
    --header "Content-Type: application/json" \
    --header "Accept: application/json" \
    --data "{
    \"performed_by\": 1,
    \"account_transaction_ids\": [
        68
    ],
    \"receipt\": {
        \"transaction_date\": \"2026-12-17\",
        \"branch_id\": 1,
        \"receipt_number\": \"KW-20261217-001\",
        \"settlement_number\": \"ST-20261217-001\",
        \"payment_method\": \"transfer\",
        \"accountable_type\": \"bank\",
        \"accountable_id\": 6,
        \"gross_amount\": 100000,
        \"external_receipt_id\": 9001,
        \"external_branch_id\": 101,
        \"external_accountable_id\": 5001
    },
    \"receipt_details\": [
        []
    ],
    \"reconciliation\": [],
    \"verification_note\": \"Verifikasi otomatis melalui API.\",
    \"approval_note\": \"Disetujui otomatis melalui API.\",
    \"auto_approve\": false
}"
</code></pre></div>


<div class="javascript-example">
    <pre><code class="language-javascript">const url = new URL(
    "http://localhost:8000/api/account-transactions/reconciliation-match"
);

const headers = {
    "Content-Type": "application/json",
    "Accept": "application/json",
};

let body = {
    "performed_by": 1,
    "account_transaction_ids": [
        68
    ],
    "receipt": {
        "transaction_date": "2026-12-17",
        "branch_id": 1,
        "receipt_number": "KW-20261217-001",
        "settlement_number": "ST-20261217-001",
        "payment_method": "transfer",
        "accountable_type": "bank",
        "accountable_id": 6,
        "gross_amount": 100000,
        "external_receipt_id": 9001,
        "external_branch_id": 101,
        "external_accountable_id": 5001
    },
    "receipt_details": [
        []
    ],
    "reconciliation": [],
    "verification_note": "Verifikasi otomatis melalui API.",
    "approval_note": "Disetujui otomatis melalui API.",
    "auto_approve": false
};

fetch(url, {
    method: "POST",
    headers,
    body: JSON.stringify(body),
}).then(response =&gt; response.json());</code></pre></div>

</span>

<span id="example-responses-POSTapi-account-transactions-reconciliation-match">
            <blockquote>
            <p>Example response (200):</p>
        </blockquote>
                <pre>

<code class="language-json" style="max-height: 300px;">{
    &quot;success&quot;: true,
    &quot;message&quot;: &quot;Rekonsiliasi dan workflow berhasil diproses sampai tahap persetujuan.&quot;,
    &quot;data&quot;: {
        &quot;receipt&quot;: {
            &quot;id&quot;: 12,
            &quot;receipt_number&quot;: &quot;KW-20261217-001&quot;,
            &quot;status&quot;: &quot;pending_approval&quot;,
            &quot;gross_amount&quot;: &quot;100000.00&quot;
        },
        &quot;workflow&quot;: {
            &quot;status&quot;: &quot;pending_approval&quot;,
            &quot;status_label&quot;: &quot;Menunggu Persetujuan&quot;
        }
    }
}</code>
 </pre>
    </span>
<span id="execution-results-POSTapi-account-transactions-reconciliation-match" hidden>
    <blockquote>Received response<span
                id="execution-response-status-POSTapi-account-transactions-reconciliation-match"></span>:
    </blockquote>
    <pre class="json"><code id="execution-response-content-POSTapi-account-transactions-reconciliation-match"
      data-empty-response-text="<Empty response>" style="max-height: 400px;"></code></pre>
</span>
<span id="execution-error-POSTapi-account-transactions-reconciliation-match" hidden>
    <blockquote>Request failed with error:</blockquote>
    <pre><code id="execution-error-message-POSTapi-account-transactions-reconciliation-match">

Tip: Check that you&#039;re properly connected to the network.
If you&#039;re a maintainer of ths API, verify that your API is running and you&#039;ve enabled CORS.
You can check the Dev Tools console for debugging information.</code></pre>
</span>
<form id="form-POSTapi-account-transactions-reconciliation-match" data-method="POST"
      data-path="api/account-transactions/reconciliation-match"
      data-authed="0"
      data-hasfiles="0"
      data-isarraybody="0"
      autocomplete="off"
      onsubmit="event.preventDefault(); executeTryOut('POSTapi-account-transactions-reconciliation-match', this);">
    <h3>
        Request&nbsp;&nbsp;&nbsp;
                    <button type="button"
                    style="background-color: #8fbcd4; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-tryout-POSTapi-account-transactions-reconciliation-match"
                    onclick="tryItOut('POSTapi-account-transactions-reconciliation-match');">Try it out ⚡
            </button>
            <button type="button"
                    style="background-color: #c97a7e; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-canceltryout-POSTapi-account-transactions-reconciliation-match"
                    onclick="cancelTryOut('POSTapi-account-transactions-reconciliation-match');" hidden>Cancel 🛑
            </button>&nbsp;&nbsp;
            <button type="submit"
                    style="background-color: #6ac174; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-executetryout-POSTapi-account-transactions-reconciliation-match"
                    data-initial-text="Send Request 💥"
                    data-loading-text="⏱ Sending..."
                    hidden>Send Request 💥
            </button>
            </h3>
            <p>
            <small class="badge badge-black">POST</small>
            <b><code>api/account-transactions/reconciliation-match</code></b>
        </p>
                <h4 class="fancy-heading-panel"><b>Headers</b></h4>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Content-Type</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Content-Type"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Accept</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Accept"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                                <h4 class="fancy-heading-panel"><b>Body Parameters</b></h4>
        <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>performed_by</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="performed_by"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="1"
               data-component="body">
    <br>
<p>ID pengguna pelaksana workflow. Example: <code>1</code></p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>account_transaction_ids</code></b>&nbsp;&nbsp;
<small>integer[]</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="account_transaction_ids[0]"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               data-component="body">
        <input type="number" style="display: none"
               name="account_transaction_ids[1]"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               data-component="body">
    <br>
<p>Daftar ID mutasi bank yang dicocokkan. Wajib untuk transfer/fintech.</p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
        <details>
            <summary style="padding-bottom: 10px;">
                <b style="line-height: 2;"><code>receipt</code></b>&nbsp;&nbsp;
<small>object</small>&nbsp;
 &nbsp;
 &nbsp;
<br>
<p>Data utama sesuai tabel receipts.</p>
            </summary>
                                                <div style="margin-left: 14px; clear: unset;">
                        <b style="line-height: 2;"><code>transaction_date</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="receipt.transaction_date"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="2026-12-17"
               data-component="body">
    <br>
<p>Tanggal transaksi (YYYY-MM-DD). Example: <code>2026-12-17</code></p>
                    </div>
                                                                <div style="margin-left: 14px; clear: unset;">
                        <b style="line-height: 2;"><code>branch_id</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="receipt.branch_id"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="1"
               data-component="body">
    <br>
<p>ID cabang. Example: <code>1</code></p>
                    </div>
                                                                <div style="margin-left: 14px; clear: unset;">
                        <b style="line-height: 2;"><code>receipt_number</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="receipt.receipt_number"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="KW-20261217-001"
               data-component="body">
    <br>
<p>Nomor kwitansi unik. Example: <code>KW-20261217-001</code></p>
                    </div>
                                                                <div style="margin-left: 14px; clear: unset;">
                        <b style="line-height: 2;"><code>settlement_number</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="receipt.settlement_number"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="ST-20261217-001"
               data-component="body">
    <br>
<p>Nomor settlement unik. Example: <code>ST-20261217-001</code></p>
                    </div>
                                                                <div style="margin-left: 14px; clear: unset;">
                        <b style="line-height: 2;"><code>payment_method</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="receipt.payment_method"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="transfer"
               data-component="body">
    <br>
<p>Metode pembayaran: cash, transfer, fintech, atau goods. Example: <code>transfer</code></p>
                    </div>
                                                                <div style="margin-left: 14px; clear: unset;">
                        <b style="line-height: 2;"><code>accountable_type</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="receipt.accountable_type"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="bank"
               data-component="body">
    <br>
<p>Jenis akun penerimaan (bank/cash/fintech atau FQCN model). Example: <code>bank</code></p>
                    </div>
                                                                <div style="margin-left: 14px; clear: unset;">
                        <b style="line-height: 2;"><code>accountable_id</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="receipt.accountable_id"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="6"
               data-component="body">
    <br>
<p>ID akun penerimaan. Example: <code>6</code></p>
                    </div>
                                                                <div style="margin-left: 14px; clear: unset;">
                        <b style="line-height: 2;"><code>gross_amount</code></b>&nbsp;&nbsp;
<small>number</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="receipt.gross_amount"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="100000"
               data-component="body">
    <br>
<p>Nominal bruto. Example: <code>100000</code></p>
                    </div>
                                                                <div style="margin-left: 14px; clear: unset;">
                        <b style="line-height: 2;"><code>external_receipt_id</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="receipt.external_receipt_id"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="9001"
               data-component="body">
    <br>
<p>ID receipt pada sistem eksternal. Example: <code>9001</code></p>
                    </div>
                                                                <div style="margin-left: 14px; clear: unset;">
                        <b style="line-height: 2;"><code>external_branch_id</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="receipt.external_branch_id"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="101"
               data-component="body">
    <br>
<p>ID cabang pada sistem eksternal. Example: <code>101</code></p>
                    </div>
                                                                <div style="margin-left: 14px; clear: unset;">
                        <b style="line-height: 2;"><code>external_accountable_id</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="receipt.external_accountable_id"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="5001"
               data-component="body">
    <br>
<p>ID akun pada sistem eksternal. Example: <code>5001</code></p>
                    </div>
                                    </details>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
        <details>
            <summary style="padding-bottom: 10px;">
                <b style="line-height: 2;"><code>receipt_details</code></b>&nbsp;&nbsp;
<small>object[]</small>&nbsp;
 &nbsp;
 &nbsp;
<br>
<p>Rincian penerimaan sesuai tabel receipt_details.</p>
            </summary>
                                                <div style=" margin-left: 14px; clear: unset;">
        <details>
            <summary style="padding-bottom: 10px;">
                <b style="line-height: 2;"><code>*</code></b>&nbsp;&nbsp;
<small>object</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
<br>

            </summary>
                                                <div style="margin-left: 28px; clear: unset;">
                        <b style="line-height: 2;"><code>donor_snapshot_name</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="receipt_details.*.donor_snapshot_name"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="Donatur A"
               data-component="body">
    <br>
<p>Nama donatur. Example: <code>Donatur A</code></p>
                    </div>
                                                                <div style="margin-left: 28px; clear: unset;">
                        <b style="line-height: 2;"><code>amount</code></b>&nbsp;&nbsp;
<small>number</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="receipt_details.*.amount"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="100000"
               data-component="body">
    <br>
<p>Nominal rincian. Example: <code>100000</code></p>
                    </div>
                                                                <div style="margin-left: 28px; clear: unset;">
                        <b style="line-height: 2;"><code>fund_source_id</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="receipt_details.*.fund_source_id"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="1"
               data-component="body">
    <br>
<p>ID sumber dana. Example: <code>1</code></p>
                    </div>
                                                                <div style="margin-left: 28px; clear: unset;">
                        <b style="line-height: 2;"><code>external_receipt_detail_id</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="receipt_details.*.external_receipt_detail_id"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="7001"
               data-component="body">
    <br>
<p>ID detail pada sistem eksternal. Example: <code>7001</code></p>
                    </div>
                                                                <div style="margin-left: 28px; clear: unset;">
                        <b style="line-height: 2;"><code>external_donor_id</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="receipt_details.*.external_donor_id"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="8001"
               data-component="body">
    <br>
<p>ID donatur pada sistem eksternal. Example: <code>8001</code></p>
                    </div>
                                                                <div style="margin-left: 28px; clear: unset;">
                        <b style="line-height: 2;"><code>external_fund_source_id</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="receipt_details.*.external_fund_source_id"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="6001"
               data-component="body">
    <br>
<p>ID sumber dana pada sistem eksternal. Example: <code>6001</code></p>
                    </div>
                                    </details>
        </div>
                                        </details>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>reconciliation</code></b>&nbsp;&nbsp;
<small>object</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="reconciliation"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value=""
               data-component="body">
    <br>
<p>Opsi data rekonsiliasi (reconciliation_number, period_start, period_end, reconciliation_date, notes).</p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>verification_note</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="verification_note"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="Verifikasi otomatis melalui API."
               data-component="body">
    <br>
<p>Catatan verifikasi otomatis. Example: <code>Verifikasi otomatis melalui API.</code></p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>approval_note</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="approval_note"                data-endpoint="POSTapi-account-transactions-reconciliation-match"
               value="Disetujui otomatis melalui API."
               data-component="body">
    <br>
<p>Catatan persetujuan otomatis (bila auto_approve true). Example: <code>Disetujui otomatis melalui API.</code></p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>auto_approve</code></b>&nbsp;&nbsp;
<small>boolean</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <label data-endpoint="POSTapi-account-transactions-reconciliation-match" style="display: none">
            <input type="radio" name="auto_approve"
                   value="true"
                   data-endpoint="POSTapi-account-transactions-reconciliation-match"
                   data-component="body"             >
            <code>true</code>
        </label>
        <label data-endpoint="POSTapi-account-transactions-reconciliation-match" style="display: none">
            <input type="radio" name="auto_approve"
                   value="false"
                   data-endpoint="POSTapi-account-transactions-reconciliation-match"
                   data-component="body"             >
            <code>false</code>
        </label>
    <br>
<p>Langsung setujui transaksi setelah pengajuan approval. Example: <code>false</code></p>
        </div>
        </form>

                    <h2 id="manajemen-transaksi-akun-GETapi-account-transactions--id-">Ambil Detail Mutasi Bank</h2>

<p>
</p>

<p>Mengambil detail data mutasi bank berdasarkan ID.</p>

<span id="example-requests-GETapi-account-transactions--id-">
<blockquote>Example request:</blockquote>


<div class="bash-example">
    <pre><code class="language-bash">curl --request GET \
    --get "http://localhost:8000/api/account-transactions/1" \
    --header "Content-Type: application/json" \
    --header "Accept: application/json"</code></pre></div>


<div class="javascript-example">
    <pre><code class="language-javascript">const url = new URL(
    "http://localhost:8000/api/account-transactions/1"
);

const headers = {
    "Content-Type": "application/json",
    "Accept": "application/json",
};


fetch(url, {
    method: "GET",
    headers,
}).then(response =&gt; response.json());</code></pre></div>

</span>

<span id="example-responses-GETapi-account-transactions--id-">
            <blockquote>
            <p>Example response (200):</p>
        </blockquote>
                <pre>

<code class="language-json" style="max-height: 300px;">{
    &quot;success&quot;: true,
    &quot;message&quot;: &quot;Data mutasi bank berhasil diambil.&quot;,
    &quot;data&quot;: {
        &quot;id&quot;: 1,
        &quot;journal_id&quot;: null,
        &quot;bank_account_id&quot;: null,
        &quot;source_id&quot;: null,
        &quot;bank_code&quot;: &quot;1&quot;,
        &quot;bank_name&quot;: &quot;a&quot;,
        &quot;debit&quot;: &quot;0.00&quot;,
        &quot;credit&quot;: &quot;100.00&quot;,
        &quot;transaction_date&quot;: &quot;2026-08-01&quot;,
        &quot;transaction_time&quot;: null,
        &quot;description&quot;: &quot;test&quot;,
        &quot;reference&quot;: &quot;trx-12345&quot;,
        &quot;is_matched&quot;: false,
        &quot;created_at&quot;: &quot;2026-08-31&quot;,
        &quot;updated_at&quot;: &quot;2026-08-31&quot;,
        &quot;deleted_at&quot;: null
    }
}</code>
 </pre>
    </span>
<span id="execution-results-GETapi-account-transactions--id-" hidden>
    <blockquote>Received response<span
                id="execution-response-status-GETapi-account-transactions--id-"></span>:
    </blockquote>
    <pre class="json"><code id="execution-response-content-GETapi-account-transactions--id-"
      data-empty-response-text="<Empty response>" style="max-height: 400px;"></code></pre>
</span>
<span id="execution-error-GETapi-account-transactions--id-" hidden>
    <blockquote>Request failed with error:</blockquote>
    <pre><code id="execution-error-message-GETapi-account-transactions--id-">

Tip: Check that you&#039;re properly connected to the network.
If you&#039;re a maintainer of ths API, verify that your API is running and you&#039;ve enabled CORS.
You can check the Dev Tools console for debugging information.</code></pre>
</span>
<form id="form-GETapi-account-transactions--id-" data-method="GET"
      data-path="api/account-transactions/{id}"
      data-authed="0"
      data-hasfiles="0"
      data-isarraybody="0"
      autocomplete="off"
      onsubmit="event.preventDefault(); executeTryOut('GETapi-account-transactions--id-', this);">
    <h3>
        Request&nbsp;&nbsp;&nbsp;
                    <button type="button"
                    style="background-color: #8fbcd4; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-tryout-GETapi-account-transactions--id-"
                    onclick="tryItOut('GETapi-account-transactions--id-');">Try it out ⚡
            </button>
            <button type="button"
                    style="background-color: #c97a7e; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-canceltryout-GETapi-account-transactions--id-"
                    onclick="cancelTryOut('GETapi-account-transactions--id-');" hidden>Cancel 🛑
            </button>&nbsp;&nbsp;
            <button type="submit"
                    style="background-color: #6ac174; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-executetryout-GETapi-account-transactions--id-"
                    data-initial-text="Send Request 💥"
                    data-loading-text="⏱ Sending..."
                    hidden>Send Request 💥
            </button>
            </h3>
            <p>
            <small class="badge badge-green">GET</small>
            <b><code>api/account-transactions/{id}</code></b>
        </p>
                <h4 class="fancy-heading-panel"><b>Headers</b></h4>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Content-Type</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Content-Type"                data-endpoint="GETapi-account-transactions--id-"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Accept</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Accept"                data-endpoint="GETapi-account-transactions--id-"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                        <h4 class="fancy-heading-panel"><b>URL Parameters</b></h4>
                    <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>id</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="id"                data-endpoint="GETapi-account-transactions--id-"
               value="1"
               data-component="url">
    <br>
<p>ID dari mutasi bank. Example: <code>1</code></p>
            </div>
                    </form>

                    <h2 id="manajemen-transaksi-akun-PATCHapi-account-transactions--id-">Update Mutasi Bank</h2>

<p>
</p>

<p>Mengupdate data mutasi bank berdasarkan ID.</p>

<span id="example-requests-PATCHapi-account-transactions--id-">
<blockquote>Example request:</blockquote>


<div class="bash-example">
    <pre><code class="language-bash">curl --request PATCH \
    "http://localhost:8000/api/account-transactions/1" \
    --header "Content-Type: application/json" \
    --header "Accept: application/json" \
    --data "{
    \"debit\": \"0.00\",
    \"credit\": \"100.00\",
    \"transaction_date\": \"2026-08-01\",
    \"transaction_time\": \"10:00:00\",
    \"description\": \"Pembayaran layanan\",
    \"reference\": \"trx-12345\",
    \"fee_amount\": \"0.00\",
    \"is_matched\": true
}"
</code></pre></div>


<div class="javascript-example">
    <pre><code class="language-javascript">const url = new URL(
    "http://localhost:8000/api/account-transactions/1"
);

const headers = {
    "Content-Type": "application/json",
    "Accept": "application/json",
};

let body = {
    "debit": "0.00",
    "credit": "100.00",
    "transaction_date": "2026-08-01",
    "transaction_time": "10:00:00",
    "description": "Pembayaran layanan",
    "reference": "trx-12345",
    "fee_amount": "0.00",
    "is_matched": true
};

fetch(url, {
    method: "PATCH",
    headers,
    body: JSON.stringify(body),
}).then(response =&gt; response.json());</code></pre></div>

</span>

<span id="example-responses-PATCHapi-account-transactions--id-">
            <blockquote>
            <p>Example response (200):</p>
        </blockquote>
                <pre>

<code class="language-json" style="max-height: 300px;">{
    &quot;success&quot;: true,
    &quot;message&quot;: &quot;Data mutasi bank berhasil diperbarui.&quot;,
    &quot;data&quot;: {
        &quot;id&quot;: 1,
        &quot;description&quot;: &quot;Pembayaran layanan&quot;,
        &quot;is_matched&quot;: true,
        &quot;updated_at&quot;: &quot;2026-10-28&quot;
    }
}</code>
 </pre>
    </span>
<span id="execution-results-PATCHapi-account-transactions--id-" hidden>
    <blockquote>Received response<span
                id="execution-response-status-PATCHapi-account-transactions--id-"></span>:
    </blockquote>
    <pre class="json"><code id="execution-response-content-PATCHapi-account-transactions--id-"
      data-empty-response-text="<Empty response>" style="max-height: 400px;"></code></pre>
</span>
<span id="execution-error-PATCHapi-account-transactions--id-" hidden>
    <blockquote>Request failed with error:</blockquote>
    <pre><code id="execution-error-message-PATCHapi-account-transactions--id-">

Tip: Check that you&#039;re properly connected to the network.
If you&#039;re a maintainer of ths API, verify that your API is running and you&#039;ve enabled CORS.
You can check the Dev Tools console for debugging information.</code></pre>
</span>
<form id="form-PATCHapi-account-transactions--id-" data-method="PATCH"
      data-path="api/account-transactions/{id}"
      data-authed="0"
      data-hasfiles="0"
      data-isarraybody="0"
      autocomplete="off"
      onsubmit="event.preventDefault(); executeTryOut('PATCHapi-account-transactions--id-', this);">
    <h3>
        Request&nbsp;&nbsp;&nbsp;
                    <button type="button"
                    style="background-color: #8fbcd4; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-tryout-PATCHapi-account-transactions--id-"
                    onclick="tryItOut('PATCHapi-account-transactions--id-');">Try it out ⚡
            </button>
            <button type="button"
                    style="background-color: #c97a7e; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-canceltryout-PATCHapi-account-transactions--id-"
                    onclick="cancelTryOut('PATCHapi-account-transactions--id-');" hidden>Cancel 🛑
            </button>&nbsp;&nbsp;
            <button type="submit"
                    style="background-color: #6ac174; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-executetryout-PATCHapi-account-transactions--id-"
                    data-initial-text="Send Request 💥"
                    data-loading-text="⏱ Sending..."
                    hidden>Send Request 💥
            </button>
            </h3>
            <p>
            <small class="badge badge-purple">PATCH</small>
            <b><code>api/account-transactions/{id}</code></b>
        </p>
                <h4 class="fancy-heading-panel"><b>Headers</b></h4>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Content-Type</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Content-Type"                data-endpoint="PATCHapi-account-transactions--id-"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Accept</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Accept"                data-endpoint="PATCHapi-account-transactions--id-"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                        <h4 class="fancy-heading-panel"><b>URL Parameters</b></h4>
                    <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>id</code></b>&nbsp;&nbsp;
<small>integer</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="number" style="display: none"
               step="any"               name="id"                data-endpoint="PATCHapi-account-transactions--id-"
               value="1"
               data-component="url">
    <br>
<p>ID dari mutasi bank. Example: <code>1</code></p>
            </div>
                            <h4 class="fancy-heading-panel"><b>Body Parameters</b></h4>
        <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>debit</code></b>&nbsp;&nbsp;
<small>decimal</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="debit"                data-endpoint="PATCHapi-account-transactions--id-"
               value="0.00"
               data-component="body">
    <br>
<p>Jumlah debit. Example: <code>0.00</code></p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>credit</code></b>&nbsp;&nbsp;
<small>decimal</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="credit"                data-endpoint="PATCHapi-account-transactions--id-"
               value="100.00"
               data-component="body">
    <br>
<p>Jumlah kredit. Example: <code>100.00</code></p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>transaction_date</code></b>&nbsp;&nbsp;
<small>date</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="transaction_date"                data-endpoint="PATCHapi-account-transactions--id-"
               value="2026-08-01"
               data-component="body">
    <br>
<p>Tanggal transaksi. Example: <code>2026-08-01</code></p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>transaction_time</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="transaction_time"                data-endpoint="PATCHapi-account-transactions--id-"
               value="10:00:00"
               data-component="body">
    <br>
<p>Waktu transaksi. Example: <code>10:00:00</code></p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>description</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="description"                data-endpoint="PATCHapi-account-transactions--id-"
               value="Pembayaran layanan"
               data-component="body">
    <br>
<p>Deskripsi transaksi. Example: <code>Pembayaran layanan</code></p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>reference</code></b>&nbsp;&nbsp;
<small>string</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="reference"                data-endpoint="PATCHapi-account-transactions--id-"
               value="trx-12345"
               data-component="body">
    <br>
<p>Referensi transaksi. Example: <code>trx-12345</code></p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>fee_amount</code></b>&nbsp;&nbsp;
<small>decimal</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="fee_amount"                data-endpoint="PATCHapi-account-transactions--id-"
               value="0.00"
               data-component="body">
    <br>
<p>Biaya transaksi. Example: <code>0.00</code></p>
        </div>
                <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>is_matched</code></b>&nbsp;&nbsp;
<small>boolean</small>&nbsp;
<i>optional</i> &nbsp;
 &nbsp;
                <label data-endpoint="PATCHapi-account-transactions--id-" style="display: none">
            <input type="radio" name="is_matched"
                   value="true"
                   data-endpoint="PATCHapi-account-transactions--id-"
                   data-component="body"             >
            <code>true</code>
        </label>
        <label data-endpoint="PATCHapi-account-transactions--id-" style="display: none">
            <input type="radio" name="is_matched"
                   value="false"
                   data-endpoint="PATCHapi-account-transactions--id-"
                   data-component="body"             >
            <code>false</code>
        </label>
    <br>
<p>Status penyesuaian. Example: <code>true</code></p>
        </div>
        </form>

                    <h2 id="manajemen-transaksi-akun-PATCHapi-account-transactions-batch-update">Batch Update Mutasi Bank (is_matched = true)</h2>

<p>
</p>

<p>Mengupdate status is_matched menjadi true untuk beberapa ID sekaligus.</p>

<span id="example-requests-PATCHapi-account-transactions-batch-update">
<blockquote>Example request:</blockquote>


<div class="bash-example">
    <pre><code class="language-bash">curl --request PATCH \
    "http://localhost:8000/api/account-transactions/batch-update" \
    --header "Content-Type: application/json" \
    --header "Accept: application/json" \
    --data "{
    \"ids\": [
        1,
        2,
        3,
        4,
        5
    ]
}"
</code></pre></div>


<div class="javascript-example">
    <pre><code class="language-javascript">const url = new URL(
    "http://localhost:8000/api/account-transactions/batch-update"
);

const headers = {
    "Content-Type": "application/json",
    "Accept": "application/json",
};

let body = {
    "ids": [
        1,
        2,
        3,
        4,
        5
    ]
};

fetch(url, {
    method: "PATCH",
    headers,
    body: JSON.stringify(body),
}).then(response =&gt; response.json());</code></pre></div>

</span>

<span id="example-responses-PATCHapi-account-transactions-batch-update">
            <blockquote>
            <p>Example response (200):</p>
        </blockquote>
                <pre>

<code class="language-json" style="max-height: 300px;">{
    &quot;success&quot;: true,
    &quot;message&quot;: &quot;Proses batch update selesai.&quot;,
    &quot;data&quot;: {
        &quot;success_count&quot;: 3,
        &quot;failed_count&quot;: 2,
        &quot;failed_ids&quot;: [
            4,
            5
        ]
    }
}</code>
 </pre>
    </span>
<span id="execution-results-PATCHapi-account-transactions-batch-update" hidden>
    <blockquote>Received response<span
                id="execution-response-status-PATCHapi-account-transactions-batch-update"></span>:
    </blockquote>
    <pre class="json"><code id="execution-response-content-PATCHapi-account-transactions-batch-update"
      data-empty-response-text="<Empty response>" style="max-height: 400px;"></code></pre>
</span>
<span id="execution-error-PATCHapi-account-transactions-batch-update" hidden>
    <blockquote>Request failed with error:</blockquote>
    <pre><code id="execution-error-message-PATCHapi-account-transactions-batch-update">

Tip: Check that you&#039;re properly connected to the network.
If you&#039;re a maintainer of ths API, verify that your API is running and you&#039;ve enabled CORS.
You can check the Dev Tools console for debugging information.</code></pre>
</span>
<form id="form-PATCHapi-account-transactions-batch-update" data-method="PATCH"
      data-path="api/account-transactions/batch-update"
      data-authed="0"
      data-hasfiles="0"
      data-isarraybody="0"
      autocomplete="off"
      onsubmit="event.preventDefault(); executeTryOut('PATCHapi-account-transactions-batch-update', this);">
    <h3>
        Request&nbsp;&nbsp;&nbsp;
                    <button type="button"
                    style="background-color: #8fbcd4; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-tryout-PATCHapi-account-transactions-batch-update"
                    onclick="tryItOut('PATCHapi-account-transactions-batch-update');">Try it out ⚡
            </button>
            <button type="button"
                    style="background-color: #c97a7e; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-canceltryout-PATCHapi-account-transactions-batch-update"
                    onclick="cancelTryOut('PATCHapi-account-transactions-batch-update');" hidden>Cancel 🛑
            </button>&nbsp;&nbsp;
            <button type="submit"
                    style="background-color: #6ac174; padding: 5px 10px; border-radius: 5px; border-width: thin;"
                    id="btn-executetryout-PATCHapi-account-transactions-batch-update"
                    data-initial-text="Send Request 💥"
                    data-loading-text="⏱ Sending..."
                    hidden>Send Request 💥
            </button>
            </h3>
            <p>
            <small class="badge badge-purple">PATCH</small>
            <b><code>api/account-transactions/batch-update</code></b>
        </p>
                <h4 class="fancy-heading-panel"><b>Headers</b></h4>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Content-Type</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Content-Type"                data-endpoint="PATCHapi-account-transactions-batch-update"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                                <div style="padding-left: 28px; clear: unset;">
                <b style="line-height: 2;"><code>Accept</code></b>&nbsp;&nbsp;
&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="Accept"                data-endpoint="PATCHapi-account-transactions-batch-update"
               value="application/json"
               data-component="header">
    <br>
<p>Example: <code>application/json</code></p>
            </div>
                                <h4 class="fancy-heading-panel"><b>Body Parameters</b></h4>
        <div style=" padding-left: 28px;  clear: unset;">
            <b style="line-height: 2;"><code>ids</code></b>&nbsp;&nbsp;
<small>string[]</small>&nbsp;
 &nbsp;
 &nbsp;
                <input type="text" style="display: none"
                              name="ids[0]"                data-endpoint="PATCHapi-account-transactions-batch-update"
               data-component="body">
        <input type="text" style="display: none"
               name="ids[1]"                data-endpoint="PATCHapi-account-transactions-batch-update"
               data-component="body">
    <br>
<p>Daftar ID yang akan diupdate.</p>
        </div>
        </form>

            

        
    </div>
    <div class="dark-box">
                    <div class="lang-selector">
                                                        <button type="button" class="lang-button" data-language-name="bash">bash</button>
                                                        <button type="button" class="lang-button" data-language-name="javascript">javascript</button>
                            </div>
            </div>
</div>
</body>
</html>

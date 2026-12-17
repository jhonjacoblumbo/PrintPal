<?php
declare(strict_types=1);
/* Public pages: landing, login and register. */
defined('ROOT') or exit;

function view_landing(): void
{
    ob_start(); ?>
<section class="hero"><h1>Printing requests, without the queue at the counter</h1>
<p class="sub">Send documents, tarpaulin designs and photos to the shop, know the cost in advance, and follow each request until it is ready. Pick it up or have it delivered. Choose how you are using PrintPal.</p></section>
<div class="grid">
<div class="card marks"><h2>For customers</h2>
<p>Anyone can register, upload a file (documents, tarpaulin, ID pictures, photos, photocards), see the cost and estimated ready date before submitting, and track the request. New accounts are checked by the shop first.</p>
<a class="btn" href="?p=login&amp;as=student">Customer login</a>
<a href="?p=register&amp;as=student" style="margin-left:12px">Register</a></div>
<div class="card marks"><h2>For the shop</h2>
<p>See incoming requests, update their status, and record cash payments.</p>
<a class="btn alt" href="?p=login&amp;as=shop">Shop login</a>
<a href="?p=register&amp;as=shop" style="margin-left:12px">Register staff</a></div>
</div>
<section class="steps" aria-label="How it works"><h2>How it works</h2><ol>
<li><b>Upload</b><span>Send your file and choose what to print: documents, tarpaulin, photos, photocards and more.</span></li>
<li><b>Track</b><span>See the cost and estimated ready date up front and follow your request from Pending to Completed.</span></li>
<li><b>Pay and receive</b><span>Pick up at the shop, or ask for delivery (shipping fee applies). Pay in cash.</span></li>
</ol></section>
<?php
    layout('Welcome', (string) ob_get_clean());
}

function view_login(string $as): void
{
    $shop = $as === 'shop';
    ob_start(); ?>
<div class="card narrow marks"><h1><?= $shop ? 'Shop login' : 'Customer login' ?></h1>
<p class="sub"><?= $shop ? 'For printing shop staff.' : 'Sign in to send and track your print requests.' ?></p>
<form method="post" action="?p=login&amp;as=<?= $as ?>"><?= csrf_field() ?>
<div class="field"><label for="u">Username</label><input id="u" name="username" required autofocus autocomplete="username"></div>
<div class="field"><label for="p">Password</label><input id="p" name="password" type="password" required></div>
<button>Log in</button> <a href="?p=register&amp;as=<?= $as ?>" style="margin-left:12px"><?= $shop ? 'Register shop staff' : 'Create an account' ?></a>
</form>
<p class="sub" style="margin:18px 0 0"><a href="?p=login&amp;as=<?= $shop ? 'student' : 'shop' ?>"><?= $shop ? 'I am a customer' : 'I work at the shop' ?></a></p></div>
<?php
    layout($shop ? 'Shop login' : 'Customer login', (string) ob_get_clean());
}

function view_register(string $as): void
{
    $shop = $as === 'shop';
    ob_start(); ?>
<div class="card <?= $shop ? 'narrow' : 'wide' ?> marks"><h1><?= $shop ? 'Register shop staff' : 'Create account' ?></h1>
<p class="sub"><?= $shop ? 'You need the shop access code from the shop owner or admin.' : 'Open to everyone. We ask for these details to prevent fraud and to contact you about your prints. The shop reviews every new account before it can send requests.' ?></p>
<form method="post" action="?p=register&amp;as=<?= $as ?>"><?= csrf_field() ?>
<?php if ($shop): ?>
<div class="field"><label for="n">Full name</label><input id="n" name="name" required autofocus></div>
<div class="field"><label for="u">Username</label><input id="u" name="username" required pattern="[A-Za-z0-9_]{3,20}" title="3-20 letters, numbers or underscores"></div>
<div class="field"><label for="p">Password (6+ characters)</label><input id="p" name="password" type="password" minlength="6" required></div>
<div class="field"><label for="c">Shop access code</label><input id="c" name="code" required autocomplete="off"></div>
<?php else: ?>
<div class="grid">
<div class="field"><label for="n">Full name (as on your valid ID)</label><input id="n" name="name" required autofocus maxlength="60"></div>
<div class="field"><label for="u">Username</label><input id="u" name="username" required maxlength="20" pattern="[A-Za-z0-9_]{3,20}" title="3-20 letters, numbers or underscores" autocomplete="username"></div>
<div class="field"><label for="m">Mobile number</label><input id="m" name="mobile" required inputmode="tel" placeholder="09123456789" maxlength="16"></div>
<div class="field"><label for="e">Email address</label><input id="e" name="email" type="email" required maxlength="100"></div>
<div class="field"><label for="fb">Facebook account</label><input id="fb" name="facebook" required maxlength="100" placeholder="facebook.com/yourname or profile name"></div>
<div class="field"><label for="p">Password (6+ characters)</label><input id="p" name="password" type="password" minlength="6" required></div>
<div class="field" style="grid-column:1/-1"><label for="a">Home address (barangay, town / city)</label><input id="a" name="address" required minlength="8" maxlength="150"></div>
</div>
<label class="check"><input type="checkbox" name="agree" value="1" required><span>I confirm that these details are true and that they are mine. The shop may contact me and keep them in its printing records, and may ask to see a valid ID when I collect my prints.</span></label>
<?php endif; ?>
<p><button>Create account</button> <a href="?p=login&amp;as=<?= $as ?>" style="margin-left:12px">I already have one</a></p>
</form></div>
<?php
    layout($shop ? 'Register shop staff' : 'Register', (string) ob_get_clean());
}

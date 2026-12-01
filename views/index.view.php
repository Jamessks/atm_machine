<?php require('partials/head.php') ?>
<?php require('partials/banner.php') ?>

<main class="mx-auto max-w-3xl py-6 px-4 space-y-6">
    <section id="setup" class="bg-white p-4 rounded shadow">
        <h2 class="text-xl font-semibold mb-4">Initialise</h2>
        <form id="initialise-form" class="space-y-2">
            <?php foreach ($denominations as $value): ?>
                <label class="block">
                    $<?= $value ?> notes
                    <input type="number" min="0" step="1" value="0" data-note="<?= $value ?>" class="ml-2 border rounded px-2 py-1 w-24">
                </label>
            <?php endforeach; ?>
            <button type="submit" class="text-white bg-blue-500 hover:bg-blue-700 py-2 px-4 rounded">Initialise</button>
        </form>
    </section>

    <section id="machine" class="bg-white p-4 rounded shadow" hidden>
        <h2 class="text-xl font-semibold mb-4">Inventory</h2>
        <table class="mb-2">
            <thead>
                <tr><th class="text-left pr-8">Note</th><th class="text-left">Count</th></tr>
            </thead>
            <tbody id="inventory"></tbody>
        </table>
        <p class="font-bold">Total: $<span id="total">0</span></p>

        <h2 class="text-xl font-semibold my-4">Withdraw</h2>
        <form id="withdraw-form">
            <input type="number" id="amount" min="1" step="1" required class="border rounded px-2 py-1 w-32">
            <button type="submit" class="text-white bg-blue-500 hover:bg-blue-700 py-2 px-4 rounded">Withdraw</button>
        </form>
    </section>

    <p id="outcome" class="font-semibold"></p>

    <section id="history-section" class="bg-white p-4 rounded shadow" hidden>
        <h2 class="text-xl font-semibold mb-4">History</h2>
        <ol id="history" class="list-decimal ml-6"></ol>
    </section>
</main>

<?php require('partials/footer.php') ?>

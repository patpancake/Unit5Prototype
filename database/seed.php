<?php
// seed.php: builds the database from schema.sql then loads the drinks
// run it again at any time to reset the database to as it began
require __DIR__ . '/../src/db.php';

$db = getDb();
$db->exec(file_get_contents(__DIR__ . '/schema.sql'));

$insert = $db->prepare('INSERT INTO drinks (name, description, price, stock) VALUES (?, ?, ?, ?)');

$drinks = [
    ['Flat white',     'Double shot, silky milk.',        3.20, 12],
    ['Mocha',          'Espresso with chocolate.',        3.80,  8],
    ['Chai latte',     'Spiced tea with steamed milk.',   3.50,  6],
    ['Espresso',       'Strong and short.',               2.20, 20],
    ['Cappuccino',     'Equal parts espresso, milk and foam.', 3.40, 9],
    ['Hot chocolate',  'Rich chocolate with whipped cream.',   3.00, 0],
    ['Green tea',      'Light and fresh.',                2.10, 30],
    ['Iced caramel oat latte with an extra shot and vanilla', 'A long name on purpose: does it fit your card?', 4.90, 3],
];

foreach ($drinks as $d) {
    $insert->execute($d);
}

echo 'Loaded ' . count($drinks) . " drinks.\n";
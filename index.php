<?php
declare(strict_types=1);
session_start();
$db = new PDO('sqlite:' . __DIR__ . '/inventory.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY, name TEXT NOT NULL, sku TEXT NOT NULL UNIQUE, quantity INTEGER NOT NULL DEFAULT 0, price REAL NOT NULL DEFAULT 0, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
function escape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(): void { header('Location: /'); exit; }
function token(): string { if (empty($_SESSION['token'])) $_SESSION['token'] = bin2hex(random_bytes(32)); return $_SESSION['token']; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(token(), (string)($_POST['token'] ?? ''))) { http_response_code(403); $error = 'Invalid request token.'; }
    else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'add') {
                $name = trim((string)($_POST['name'] ?? '')); $sku = trim((string)($_POST['sku'] ?? ''));
                $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
                $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
                if ($name === '' || strlen($name) > 100 || $sku === '' || strlen($sku) > 40 || $quantity === false || $quantity < 0 || $price === false || $price < 0) throw new RuntimeException('Enter a valid name, SKU, quantity, and price.');
                $stmt = $db->prepare('INSERT INTO products(name,sku,quantity,price) VALUES(?,?,?,?)'); $stmt->execute([$name,$sku,$quantity,$price]); redirect();
            } elseif ($action === 'adjust' || $action === 'delete') {
                $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT); if (!$id || $id < 1) throw new RuntimeException('Invalid product.');
                if ($action === 'delete') { $stmt=$db->prepare('DELETE FROM products WHERE id=?'); $stmt->execute([$id]); redirect(); }
                $change = filter_var($_POST['change'] ?? null, FILTER_VALIDATE_INT); if ($change === false || $change < -100000 || $change > 100000) throw new RuntimeException('Invalid adjustment.');
                $stmt=$db->prepare('UPDATE products SET quantity=quantity+? WHERE id=? AND quantity+? >= 0'); $stmt->execute([$change,$id,$change]); if (!$stmt->rowCount()) throw new RuntimeException('Product not found or insufficient stock.'); redirect();
            } else throw new RuntimeException('Unknown action.');
        } catch (PDOException $e) { $error = str_contains($e->getMessage(), 'UNIQUE') ? 'SKU already exists.' : 'Database error.'; }
        catch (RuntimeException $e) { $error = $e->getMessage(); }
    }
}
$query = trim((string)($_GET['q'] ?? ''));
if ($query !== '') { $stmt=$db->prepare('SELECT * FROM products WHERE name LIKE ? OR sku LIKE ? ORDER BY id DESC'); $stmt->execute(['%'.$query.'%','%'.$query.'%']); $products=$stmt->fetchAll(PDO::FETCH_ASSOC); }
else $products=$db->query('SELECT * FROM products ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
$summary=$db->query('SELECT COUNT(*) AS products, COALESCE(SUM(quantity),0) AS units, COALESCE(SUM(quantity*price),0) AS value FROM products')->fetch(PDO::FETCH_ASSOC);
?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Inventory Manager</title><style>body{font:16px system-ui;background:#f3f7f4;color:#1e2b22;margin:0}main{max-width:1050px;margin:35px auto;padding:20px}header{background:#24553a;color:white;padding:24px;border-radius:16px}.card{background:white;border-radius:12px;padding:20px;margin:18px 0;overflow:auto}input{padding:9px;margin:4px;border:1px solid #aaa;border-radius:6px}button{padding:9px 13px;background:#246b45;color:white;border:0;border-radius:6px;cursor:pointer}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:10px;border-bottom:1px solid #ddd}.danger{background:#af3232}.error{color:#af3232}</style><main><header><h1>Inventory Manager</h1><p>Track products, stock, and inventory value.</p></header><?php if($error): ?><p class="error" role="alert"><?=escape($error)?></p><?php endif; ?><div class="card"><strong><?=escape($summary['products'])?></strong> products · <strong><?=escape($summary['units'])?></strong> units · <strong>$<?=number_format((float)$summary['value'],2)?></strong> value</div><div class="card"><h2>Add product</h2><form method="post"><input type="hidden" name="token" value="<?=escape(token())?>"><input type="hidden" name="action" value="add"><input name="name" placeholder="Product name" maxlength="100" required><input name="sku" placeholder="SKU" maxlength="40" required><input name="quantity" type="number" min="0" value="0" required><input name="price" type="number" min="0" step="0.01" value="0" required><button>Add</button></form></div><div class="card"><h2>Products</h2><form method="get"><input name="q" placeholder="Search name or SKU" value="<?=escape($query)?>"><button>Search</button></form><table><thead><tr><th>Name</th><th>SKU</th><th>Quantity</th><th>Price</th><th>Adjust stock</th><th>Delete</th></tr></thead><tbody><?php foreach($products as $p): ?><tr><td><?=escape($p['name'])?></td><td><?=escape($p['sku'])?></td><td><?=escape($p['quantity'])?></td><td>$<?=number_format((float)$p['price'],2)?></td><td><form method="post"><input type="hidden" name="token" value="<?=escape(token())?>"><input type="hidden" name="action" value="adjust"><input type="hidden" name="id" value="<?=escape($p['id'])?>"><input type="number" name="change" placeholder="+/- units" required><button>Apply</button></form></td><td><form method="post" onsubmit="return confirm('Delete this product?')"><input type="hidden" name="token" value="<?=escape(token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=escape($p['id'])?>"><button class="danger">Delete</button></form></td></tr><?php endforeach; ?></tbody></table><?php if(!$products): ?><p>No products found.</p><?php endif; ?></div></main></html>

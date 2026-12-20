
<?php
session_start();
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "my_store_system";
try {
$conn = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$conn->exec("CREATE DATABASE IF NOT EXISTS $db_name CHARACTER SET utf8mb4 COLLATE 
utf8mb4_unicode_ci");
$conn->exec("USE $db_name");
$conn->exec("CREATE TABLE IF NOT EXISTS accounts (
acc_id INT AUTO_INCREMENT PRIMARY KEY,
user_name VARCHAR(100) UNIQUE NOT NULL,
user_pass VARCHAR(100) NOT NULL,
user_type VARCHAR(20) NOT NULL
)");
$conn->exec("CREATE TABLE IF NOT EXISTS items (
item_id INT AUTO_INCREMENT PRIMARY KEY,
item_title VARCHAR(150) NOT NULL,
item_price DECIMAL(10,2) NOT NULL,
coupon_val DECIMAL(10,2) NOT NULL,
net_amount DECIMAL(10,2) NOT NULL,
photo_path VARCHAR(255) NOT NULL
)");
$checkAdmin = $conn->query("SELECT acc_id FROM accounts WHERE user_name = 'admin'")->fetch();
if (!$checkAdmin) {
$conn->exec("INSERT INTO accounts (user_name, user_pass, user_type) VALUES ('admin', '1234', 
'admin')");
}
} catch (PDOException $e) {
die("خطأ في االتصال بقاعدة البيانات: " . $e->getMessage());
}
$current_file = basename($_SERVER["PHP_SELF"]);

if (isset($_GET["exit"])) {
session_unset();
session_destroy();
header("Location: $current_file");
exit;
}
$alert = "";
if (isset($_POST["btn_login"])) {
$stmt = $conn->prepare("SELECT * FROM accounts WHERE user_name = ? AND user_pass = ?");
$stmt->execute([$_POST["u_name"], $_POST["u_pass"]]);
$account = $stmt->fetch(PDO::FETCH_ASSOC);
if ($account) {
        $_SESSION["logged_user"] = $account["user_name"];
        $_SESSION["account_role"] = $account["user_type"];
        $target = ($account["user_type"] === "admin") ? "panel" : "store_front";
        header("Location: $current_file?view=$target");
        exit;
    } else {
        $alert = "بيانات الدخول غير صحيحة، يرجى المحاولة مرة أخرى.";
    }
}

$has_admin_access = (isset($_SESSION["account_role"]) && $_SESSION["account_role"] === "admin");
$view = isset($_SESSION["logged_user"]) ? ($has_admin_access ? ($_GET["view"] ?? "panel") : 
"store_front") : "auth";عمليات المدير )إضافة، تعديل، حذف( //

if ($has_admin_access) {
 
    if (isset($_GET["remove_item"])) {
        $stmt = $conn->prepare("DELETE FROM items WHERE item_id = ?");
        $stmt->execute([(int)$_GET["remove_item"]]);
        header("Location: $current_file?view=manage_items");
        exit;
    }   
 
    if (isset($_POST["btn_save_account"])) {
        $check = $conn->prepare("SELECT acc_id FROM accounts WHERE user_name = ?");
        $check->execute([$_POST["new_user"]]);
        if ($check->fetch()) {
            $alert = "اسم المستخدم مسجل مسبقا ً، اختر اسما ً آخر.";
        } else {
            $ins = $conn->prepare("INSERT INTO accounts (user_name, user_pass, user_type) VALUES 
(?, ?, ?)");
            $ins->execute([$_POST["new_user"], $_POST["new_pass"], $_POST["acc_type"]]);
            $alert = "تمت إضافة الحساب بنجاح.";
        }
    } 
 
    if (isset($_POST["btn_save_item"])) {
        $item_id = $_POST["item_id"];
        $title   = $_POST["item_title"];
        $price   = $_POST["item_price"];
        $coupon  = $_POST["coupon_val"];
        $net     = $_POST["net_amount"];
        $photo   = $_POST["existing_photo"] ?? "";
        if (!empty($_FILES["item_photo"]["name"])) {
            if (!is_dir("images_dir")) mkdir("images_dir");
            $photo = "images_dir/" . uniqid() . "_" . basename($_FILES["item_photo"]["name"]);
            move_uploaded_file($_FILES["item_photo"]["tmp_name"], $photo);
        }
        if (!empty($item_id)) {
            $upd = $conn->prepare("UPDATE items SET item_title=?, item_price=?, coupon_val=?, 
net_amount=?, photo_path=? WHERE item_id=?");
            $upd->execute([$title, $price, $coupon, $net, $photo, (int)$item_id]);
        } else {
            $ins = $conn->prepare("INSERT INTO items (item_title, item_price, coupon_val, net_amount, 
photo_path) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$title, $price, $coupon, $net, $photo]);
        }
        header("Location: $current_file?view=manage_items");
        exit;
    }
}

$item_data = ["item_id" => "", "item_title" => "", "item_price" => "", "coupon_val" => "", 
"net_amount" => "", "photo_path" => ""];
if ($has_admin_access && $view === "modify_item" && isset($_GET["id"])) {
    $stmt = $conn->prepare("SELECT * FROM items WHERE item_id = ?");
    $stmt->execute([(int)$_GET["id"]]);
    $fetched = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($fetched) $item_data = $fetched;
}
$all_items = in_array($view, ["manage_items", "store_front"]) ? $conn->query("SELECT * FROM items 
ORDER BY item_id DESC")->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>نظام إدارة المتجر اإللكتروني</title>
    <style>
        body { background-color: #eef2f7; font-family: 'Segoe UI', Tahoma, sans-serif; margin: 30px; 
text-align: center; color: #333; }
        .container { width: 420px; margin: auto; background: #ffffff; padding: 25px; border-radius: 
8px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border-top: 5px solid #1e3a8a; }
        .container h3 { background: #1e3a8a; color: #fff; padding: 10px; border-radius: 4px; margin
top: 0; }
        .container input, .container select { width: 94%; padding: 8px; margin: 6px 0; border: 1px 
solid #cbd5e1; border-radius: 4px; }
        .container label { display: block; text-align: right; color: #1e293b; font-weight: bold; 
margin-top: 10px; font-size: 14px; }
        .action-btn { display: inline-block; padding: 9px 20px; margin: 8px 4px; background: #334155; 
color: #fff; border: none; border-radius: 4px; text-decoration: none; cursor: pointer; font-weight: 
bold; }
        .full-btn { display: block; margin: 12px 0; }
        .btn-success { background: #059669; }
        .btn-warning { background: #f59e0b; color: #000; }
        .btn-danger  { background: #dc2626; }
        .cards-wrapper { display: flex; flex-wrap: wrap; justify-content: center; gap: 20px; margin
top: 20px; }
        .product-card { width: 240px; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; 
padding: 15px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        .product-card img { width: 140px; height: 140px; object-fit: cover; border-radius: 6px; 
border: 1px solid #e2e8f0; margin-bottom: 10px; }
        .info-row { background: #f1f5f9; color: #1e293b; padding: 7px; margin: 5px 0; border-radius: 
4px; font-weight: bold; font-size: 14px; }
        table { width: 85%; margin: 20px auto; border-collapse: collapse; background: #fff; box
shadow: 0 2px 8px rgba(0,0,0,0.05); }
        th, td { border: 1px solid #cbd5e1; padding: 10px; }
        th { background: #1e3a8a; color: #fff; }
        td img { width: 75px; height: 75px; object-fit: cover; border-radius: 4px; }
        .alert-box { color: #b91c1c; background: #fee2e2; padding: 8px; border-radius: 4px; font
weight: bold; margin-top: 12px; font-size: 14px; }
    </style>
</head>
<body>
<?php if ($view === "auth") { ?>
    <div class="container">
        <h3>تسجيل الدخول للنظام</h3>
        <form method="POST">
            <input type="text" name="u_name" placeholder="أدخل اسم المستخدم" required>
            <input type="password" name="u_pass" placeholder="أدخل كلمة المرور" required>
            <button type="submit" name="btn_login" class="action-btn btn-success">تسجيل الدخول</
button>
        </form>
        <?php if ($alert !== "") { ?><div class="alert-box"><?= $alert ?></div><?php } ?>
    </div>
<?php } elseif ($view === "panel") { ?>
    <div class="container">
        <h3>لوحة التحكم الرئيسية</h3>
        <p>أهالً بك: <strong><?= htmlspecialchars($_SESSION["logged_user"]) ?></strong></p>
        <a class="action-btn full-btn" href="?view=create_item">انقر إلضافة منتج</a>
        <a class="action-btn full-btn" href="?view=manage_accounts">انقر إلدارة المستخدمين</a>
        <a class="action-btn full-btn" href="?view=manage_items">انقر لعرض المنتجات</a>
        <a class="action-btn full-btn btn-danger" href="?exit=1">تسجيل خروج</a>
    </div>
<?php } elseif ($view === "create_item" || $view === "modify_item") { ?>
    <div class="container">
        <h3><?= $view === "modify_item" ? "واجهة تعديل المنتجات" : "واجهة إضافة منتج" ?></h3>
        <form method="POST" action="?view=<?= $view ?>" enctype="multipart/form-data">
            <input type="hidden" name="item_id" value="<?= $item_data["item_id"] ?>">
            <input type="hidden" name="existing_photo" value="<?= $item_data["photo_path"] ?>">
            <label>اسم المنتج</label>
            <input type="text" name="item_title" value="<?= 
htmlspecialchars($item_data["item_title"]) ?>" required>
            <label>سعر المنتج</label>
            <input type="number" step="0.01" name="item_price" value="<?= $item_data["item_price"] ?>" 
required>
            <label>كوبون الخصم</label>
            <input type="number" step="0.01" name="coupon_val" value="<?= $item_data["coupon_val"] ?>" 
required>
            <label>المبلغ المتبقي</label>
            <input type="number" step="0.01" name="net_amount" value="<?= $item_data["net_amount"] ?>" 
required>
            <label>صورة المنتج</label>
            <input type="file" name="item_photo" accept="image/*" <?= $view === "modify_item" ? "" : 
"required" ?>>
            <button type="submit" name="btn_save_item" class="action-btn btn-success">
                <?= $view === "modify_item" ? "تحديث" : "حفظ" ?>
            </button>
            <a class="action-btn" href="?view=<?= $view === "modify_item" ? "manage_items" : "panel" ?>a/<عودة>">

        </form>
    </div>
<?php } elseif ($view === "manage_accounts") { ?>
    <div class="container">
        <h3>إدارة المستخدمين</h3>
        <form method="POST" action="?view=manage_accounts">
            <label>اسم المستخدم</label>
            <input type="text" name="new_user" required>
            <label>كلمة السر</label>
            <input type="password" name="new_pass" required>
            <label>نوع الحساب</label>
            <select name="acc_type" size="2" required>
                <option value="admin">admin</option>
                <option value="enduser" selected>enduser</option>
            </select>
            <button type="submit" name="btn_save_account" class="action-btn btn-success">حفظ</button>
            <a class="action-btn" href="?view=panel">عودة</a>
        </form>
        <?php if ($alert !== "") { ?><div class="alert-box"><?= $alert ?></div><?php } ?>
    </div>
<?php } elseif ($view === "manage_items") { ?>
    <h2>واجهة المنتجات</h2>
    <a class="action-btn btn-success" href="?view=create_item">إضافة منتج</a>
    <a class="action-btn" href="?view=panel">لوحة التحكم</a>
    <div class="cards-wrapper">
        <?php foreach ($all_items as $item) { ?>
            <div class="product-card">
                <img src="<?= htmlspecialchars($item["photo_path"]) ?>" alt="صورة المنتج">
                <div class="info-row">االسم: <?= htmlspecialchars($item["item_title"]) ?></div>
                <div class="info-row">السعر: <?= $item["item_price"] ?></div>
                <div class="info-row">الخصم: <?= $item["coupon_val"] ?></div>
                <div class="info-row">المتبقي: <?= $item["net_amount"] ?></div>
                <a class="action-btn btn-warning" href="?view=modify_item&id=<?= $item["item_id"] ?>a/<تعديل>">

                <a class="action-btn btn-danger" href="?remove_item=<?= $item["item_id"] ?>" 
onclick="return confirm('تأكيد حذف المنتج؟')">حذف</a>
            </div>
        <?php } ?>
        <?php if (empty($all_items)) echo "<p>ً ال توجد منتجات مضافة حاليا.</p>"; ?>
    </div>
<?php } elseif ($view === "store_front") { ?>
    <p>مرحبا ً بك: <strong><?= htmlspecialchars($_SESSION["logged_user"]) ?></strong> | <a href="?
exit=1" style="color:#dc2626; font-weight:bold;">تسجيل خروج</a></p>
    <h2>واجهة عرض منتجات المحل</h2>
    <table>
        <tr>
            <th>اسم المنتج</th>
            <th>سعر المنتج</th>
            <th>كوبون الخصم</th>
            <th>المبلغ المتبقي</th>
            <th>صورة المنتج</th>
        </tr>
        <?php foreach ($all_items as $item) { ?>
            <tr>
                <td><?= htmlspecialchars($item["item_title"]) ?></td>
                <td><?= $item["item_price"] ?></td>
                <td><?= $item["coupon_val"] ?></td>
                <td><?= $item["net_amount"] ?></td>
                <td><img src="<?= htmlspecialchars($item["photo_path"]) ?>" alt="صورة"></td>
            </tr>
        <?php } ?>
        <?php if (empty($all_items)) echo "<tr><td colspan='5'>ً ال توجد منتجات حاليا</td></tr>"; ?>
    </table>
<?php } ?>
</body>
</html>
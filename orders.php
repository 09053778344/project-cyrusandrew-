<?php

if (isset($_SESSION['customer_email'])) {

    $c_id = $_SESSION['customer_email'];

    $query = "select * from customer where customer_email= '$c_id'";

    $run_query = mysqli_query($con, $query);


    $get_query = mysqli_fetch_array($run_query);

    $custom_id = $get_query['customer_id'];

    $per_page = 5;
    $page = isset($_GET['page']) && (int)$_GET['page'] > 0 ? (int)$_GET['page'] : 1;
    $start_from = ($page - 1) * $per_page;

    $count_sql = "SELECT COUNT(*) AS total FROM orders WHERE c_id = '$custom_id'";
    $count_res = mysqli_query($db, $count_sql);
    $total_records_row = $count_res ? mysqli_fetch_assoc($count_res) : ['total' => 0];
    $total_records = (int)$total_records_row['total'];
    $total_pages = $total_records > 0 ? ceil($total_records / $per_page) : 1;

    $get_items = "select * from orders where c_id = '$custom_id' ORDER BY date DESC LIMIT $start_from, $per_page";
    $run_items = mysqli_query($db, $get_items);


    echo "
    <div class='cart-table my-3'>
        <div class='card shadow-sm border-0'>
            <div class='card-body p-0'>
                <div class='table-responsive'>
                    <table class='table table-striped table-hover align-middle mb-0'>
                        <thead class='thead-light'>
                            <tr>
                                <th>Order ID</th>
                                <th>Items</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
    ";


    while ($row_items = mysqli_fetch_array($run_items)) {
        $o_id = $row_items['order_id'];
        $order_id = (int)$row_items['order_id'];
        $o_qty = $row_items['order_qty'];
        $o_price = $row_items['order_price'];
        $o_date = $row_items['date'];
        $status_raw = isset($row_items['order_status']) ? strtolower($row_items['order_status']) : 'pending';
        if (!in_array($status_raw, ['pending', 'shipped', 'delivered'])) {
            $status_raw = 'pending';
        }
        $status_label = ucfirst($status_raw);
        $status_class = 'badge-secondary';
        if ($status_raw === 'shipped') {
            $status_class = 'badge-info';
        } elseif ($status_raw === 'delivered') {
            $status_class = 'badge-success';
        }


        // Fetch product names for this order
        $product_names = [];
        $items_res = mysqli_query($con, "SELECT p.product_title FROM order_items oi LEFT JOIN products p ON oi.product_id = p.products_id WHERE oi.order_id = $order_id");
        if ($items_res) {
            while ($item_row = mysqli_fetch_assoc($items_res)) {
                $product_names[] = htmlspecialchars($item_row['product_title'], ENT_QUOTES);
            }
        }
        $items_list = implode(', ', $product_names);

        echo

            "<tr style='border-bottom: 0.5px solid #ebebeb'>
        <td class='first-row'>$o_id</td>
        <td class='first-row'>$items_list</td>
        <td class='first-row'>
            $o_price
        </td>
        <td class='first-row'>$o_qty</td>
        <td class='first-row'>
            $o_date
        </td>
        <td class='first-row'>
            <span class='badge badge-pill $status_class'>$status_label</span>
        </td>
    </tr>";
    }

    if (mysqli_num_rows($run_items) === 0) {
        echo "<tr><td colspan='6' class='text-center text-muted py-4'>You have no orders yet.</td></tr>";
    }

    echo "
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    ";

    if ($total_pages > 1) {
        echo '<nav aria-label="Orders pagination" class="mt-3">
                <ul class="pagination justify-content-center pagination-sm">';
        for ($i = 1; $i <= $total_pages; $i++) {
            $active = $i === $page ? ' active' : '';
            $url = '?orders&page=' . $i;
            echo '<li class="page-item' . $active . '"><a class="page-link" href="' . $url . '">' . $i . '</a></li>';
        }
        echo '    </ul>
            </nav>';
    }
}

?>
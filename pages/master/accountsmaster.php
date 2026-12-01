<?php
$menu = "4";
$thispageid = 17;
$franchisee = 'yes';
include ('../../config/config.inc.php');
include ('../../require/header.php');

echo '<!-- Content Wrapper -->';
?>

<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <?php
            $items = [
                ["link" => "incomeexpense.htm", "color" => "#1E3A8A", "title" => "Add Transaction"],
                ["link" => "self_transfer.htm", "color" => "#FF6B00", "title" => "Self Transfer"], // Added Self Transfer
                ["link" => "transactionList.htm", "color" => "#1B5E20", "title" => "View Transactions"],
                ["link" => "customer_transactionList.htm", "color" => "#d58df3", "title" => "Customer Transactions"],
                
            ];

            if ($_SESSION['usertype'] == 'admin' || $_SESSION['usertype'] == 'subadmin') {
                $items[] = ["link" => "incomeExpenseSummary.htm", "color" => "#37474F", "title" => "Summary"];
                $items[] = ["link" => "trailbalance.htm", "color" => "#8F00FF", "title" => "Trail Balance"];
                $items[] = ["link" => "renewal_date.htm", "color" => "#ff4dd2", "title" => "Renewal Date"];
            }

            $chunkedItems = array_chunk($items, 4);

            foreach ($chunkedItems as $group) {
                echo "<div class='row row-cols-1 row-cols-md-4 g-4 mb-3'>";
                foreach ($group as $item) {
                    echo "<div class='col'>
                            <a href='{$item['link']}' class='card-modern-link'>
                                <div class='card-modern'>
                                    <div class='card-content' style='background-color: {$item['color']}'>
                                        <h5>{$item['title']}</h5>
                                    </div>
                                </div>
                            </a>
                          </div>";
                }
                echo "</div>";
            }
            ?>

        </div>
    </div>
</div>

<style>
    .card-modern {
        border-radius: 14px;
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .card-modern:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.25);
    }

    /* ✅ Compact by default (desktop & tablet) */
    .card-content {
        padding: 1rem;
        text-align: center;
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-height: 100px;
        color: #fff; /* force white text */
    }
    .card-content h5,
    .card-content p {
        color: #fff !important; /* ✅ enforce white */
    }
    .card-content h5 {
        font-weight: 600;
        margin-bottom: 4px;
        font-size: 0.95rem;
    }
    .card-content p {
        font-size: 0.8rem;
        opacity: 0.9;
        margin: 0;
    }

    /* 🔥 Mobile view only */
    @media (max-width: 767px) {
        .row-cols-md-4 > .col {
            flex: 0 0 100%;
            max-width: 100%;
        }
        .card-modern {
            border-radius: 18px;
            margin-bottom: 12px;
            box-shadow: 0 5px 14px rgba(0,0,0,0.2);
        }
        .card-content {
            padding: 1.5rem;
            min-height: 110px;
        }
        .card-content h5 {
            font-size: 1.1rem;
        }
        .card-content p {
            font-size: 0.85rem;
        }
        .card-modern-link {
            display: block;
            width: 100%;
        }
    }
</style>

<?php include ('../../../require/footer.php'); ?>

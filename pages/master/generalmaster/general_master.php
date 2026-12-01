<?php
$menu = "4";
$thispageid = 17;
$franchisee = 'yes';
include ('../../../config/config.inc.php');
include ('../../../require/header.php');

echo '<!-- Content Wrapper -->';
?>

<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <?php
            // Darker background colors for better contrast with white text
            $items = [
                ["link" => "country.htm", "color" => "#1565C0", "title" => "Country"],       // Dark Blue
                ["link" => "state.htm", "color" => "#2E7D32", "title" => "State"],          // Dark Green
                ["link" => "city.htm", "color" => "#00838F", "title" => "City"],            // Teal
                ["link" => "pincode.htm", "color" => "#EF6C00", "title" => "Pincode"],      // Deep Orange
                ["link" => "documentCat.htm", "color" => "#AD1457", "title" => "Document Category"], // Dark Pink
                ["link" => "designation.htm", "color" => "#6A1B9A", "title" => "Designation"],       // Purple
                ["link" => "category.htm", "color" => "#4527A0", "title" => "Category"],             // Indigo
                ["link" => "holidaymaster.htm", "color" => "#283593", "title" => "Holiday"],         // Dark Indigo
                ["link" => "work_status.htm", "color" => "#D84315", "title" => "Work Status"],       // Burnt Orange
                ["link" => "vehicle.htm", "color" => "#00695C", "title" => "Vehicle"],               // Teal Dark
                ["link" => "objectives.htm", "color" => "#558B2F", "title" => "Objectives"],         // Olive Green
                ["link" => "chit_master.htm", "color" => "#1E88E5", "title" => "Chit Master"],       // Bright Blue
                ["link" => "incomeexpense_mode.htm", "color" => "#1E88E5", "title" => "Mode"],
                ["link" => "terms_master.htm", "color" => "#EF5350", "title" => "Terms & Conditions"],
            ];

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
        box-shadow: 0 10px 20px rgba(0,0,0,0.3);
    }

    /* ✅ Default (desktop & tablet) */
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
        color: #fff !important;
    }
    .card-content h5 {
        font-weight: 600;
        margin-bottom: 4px;
        font-size: 0.95rem;
    }
    .card-content p {
        font-size: 0.8rem;
        opacity: 0.95;
        margin: 0;
    }

    /* 🔥 Mobile */
    @media (max-width: 767px) {
        .row-cols-md-4 > .col {
            flex: 0 0 100%;
            max-width: 100%;
        }
        .card-modern {
            border-radius: 18px;
            margin-bottom: 12px;
            box-shadow: 0 6px 16px rgba(0,0,0,0.25);
        }
        .card-content {
            padding: 1.4rem;
            min-height: 110px;
        }
        .card-content h5 {
            font-size: 1.1rem;
        }
        .card-content p {
            font-size: 0.9rem;
        }
    }
</style>

<?php include ('../../../require/footer.php'); ?>

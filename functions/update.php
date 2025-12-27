<?php
include "../connection/dbconn.php";

if (isset($_POST['update'])) {

    $id             = $_POST['id'];
    $product_name   = $_POST['product_name'];
    $quantity       = $_POST['quantity'];
    $barcode        = $_POST['barcode'];
    $category       = $_POST['category'];
    $capital_price  = $_POST['capital_price'];
    $selling_price  = $_POST['selling_price'];

    // STEP 1: Fetch existing product (to get old image path)
    $getOld = mysqli_query($conn, "SELECT img_path FROM inventory WHERE id = '$id'");
    $oldData = mysqli_fetch_assoc($getOld);
    $oldImage = $oldData['img_path'];

    // STEP 2: Handle new image (if provided)
    $newImage = $_FILES['product_image']['name'];

    if (!empty($newImage)) {
        // If user uploaded a new image
        $tmpName = $_FILES['product_image']['tmp_name'];

        // Create unique image filename
        $finalImage = time() . "_" . $newImage;
        $uploadPath = "../uploads/" . $finalImage;

        // Upload new file
        move_uploaded_file($tmpName, $uploadPath);

        // Delete old image
        if (!empty($oldImage) && file_exists("../uploads/" . $oldImage)) {
            unlink("../uploads/" . $oldImage);
        }
    } else {
        // If no new image, keep old image
        $finalImage = $oldImage;
    }

    // STEP 3: Update product record
    $query = "UPDATE inventory SET 
                product_name   = '$product_name',
                quantity       = '$quantity',
                barcode        = '$barcode',
                category       = '$category',
                capital_price  = '$capital_price',
                selling_price  = '$selling_price',
                img_path       = '$finalImage'
              WHERE id = '$id'";

    if (mysqli_query($conn, $query)) {
        echo "<script>
                alert('Product updated successfully!');
                window.location.href = '../views/inventory.php';
              </script>";
    } else {
        echo "Error updating product: " . mysqli_error($conn);
    }

    mysqli_close($conn);
}

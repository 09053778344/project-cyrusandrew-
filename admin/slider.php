<?php
require_once __DIR__.'/_auth.php';
require_once __DIR__.'/../db.php';
$msg=''; $err='';
// Handle Add New Slide (default form)
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_slide'])) {
    $name = trim($_POST['slide_name'] ?? '');
    $heading = trim($_POST['slide_heading'] ?? '');
    $text = trim($_POST['slide_text'] ?? '');
    if ($name==='') { $err='Name required'; }
    else if (empty($_FILES['slide_image']['name'])) { $err='Image required'; }
    else {
        $img = basename($_FILES['slide_image']['name']);
        $dest = __DIR__.'/../img/'.$img;
        if (move_uploaded_file($_FILES['slide_image']['tmp_name'], $dest)) {
            $n = mysqli_real_escape_string($con, $name);
            $h = mysqli_real_escape_string($con, $heading);
            $t = mysqli_real_escape_string($con, $text);
            if (mysqli_query($con, "INSERT INTO slider (slide_name, slide_image, slide_heading, slide_text) VALUES ('$n', '$img', '$h', '$t')")) {
                $msg = 'Slide added';
            } else { $err='Insert failed'; }
        } else { $err='Upload failed'; }
    }
}
// Handle Save Edited Slide
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_slide'])) {
    $id = (int)($_POST['slide_id'] ?? 0);
    $name = trim($_POST['slide_name'] ?? '');
    $heading = trim($_POST['slide_heading'] ?? '');
    $text = trim($_POST['slide_text'] ?? '');
    if ($id<=0) { $err='Invalid slide ID'; }
    else if ($name==='') { $err='Name required'; }
    else {
        $r = mysqli_query($con, "SELECT slide_image FROM slider WHERE slide_id=$id");
        $rowOld = $r ? mysqli_fetch_assoc($r) : null;
        $oldImg = $rowOld ? $rowOld['slide_image'] : '';
        $imgClause = '';
        if (!empty($_FILES['slide_image']['name'])) {
            $img = basename($_FILES['slide_image']['name']);
            $dest = __DIR__.'/../img/'.$img;
            if (move_uploaded_file($_FILES['slide_image']['tmp_name'], $dest)) {
                $imgClause = ", slide_image='".mysqli_real_escape_string($con, $img)."'";
                // delete old image
                $p = __DIR__.'/../img/'.$oldImg;
                if ($oldImg && is_file($p)) { @unlink($p); }
            } else { $err='Upload failed'; }
        }
        if ($err==='') {
            $n = mysqli_real_escape_string($con, $name);
            $h = mysqli_real_escape_string($con, $heading);
            $t = mysqli_real_escape_string($con, $text);
            $q = "UPDATE slider SET slide_name='$n', slide_heading='$h', slide_text='$t' $imgClause WHERE slide_id=$id";
            if (mysqli_query($con, $q)) { $msg='Slide updated'; } else { $err='Update failed'; }
        }
    }
}
if (isset($_GET['del'])) {
    $id = (int)$_GET['del'];
    if ($id > 0) {
        // Delete only the slide record; keep the image file on disk
        mysqli_query($con, "DELETE FROM slider WHERE slide_id=$id");
    }
    header('Location: slider.php');
    exit;
}
$editRow = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $er = mysqli_query($con, "SELECT * FROM slider WHERE slide_id=$eid");
    if ($er && mysqli_num_rows($er)===1) { $editRow = mysqli_fetch_assoc($er); }
}
$rows = mysqli_query($con, "SELECT * FROM slider ORDER BY slide_id DESC");

$pageTitle = 'Slider Management';
$activePage = 'slider';
include __DIR__.'/includes/admin_header.php';
?>

<div class="container px-6 mx-auto grid">
    <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
        Slider Management
    </h2>

    <?php if($msg): ?>
    <div class="px-4 py-3 mb-4 text-sm text-green-700 bg-green-100 rounded-lg dark:bg-green-700 dark:text-green-100">
        <?php echo htmlspecialchars($msg); ?>
    </div>
    <?php endif; ?>
    
    <?php if($err): ?>
    <div class="px-4 py-3 mb-4 text-sm text-red-700 bg-red-100 rounded-lg dark:bg-red-700 dark:text-red-100">
        <?php echo htmlspecialchars($err); ?>
    </div>
    <?php endif; ?>

    <?php if($editRow): ?>
    <!-- Edit Slide Form -->
    <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
        <div class="px-4 py-3 border-b dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">
                Edit Slide #<?php echo $editRow['slide_id']; ?>
            </h3>
        </div>
        <div class="p-4">
            <form method="post" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="slide_id" value="<?php echo $editRow['slide_id']; ?>">
                
                <div>
                    <label class="block text-sm mb-1">
                        <span class="text-gray-700 dark:text-gray-400">Name</span>
                        <input type="text" name="slide_name" 
                               class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                               value="<?php echo htmlspecialchars($editRow['slide_name']); ?>" required>
                    </label>
                </div>

                <div>
                    <label class="block text-sm mb-1">
                        <span class="text-gray-700 dark:text-gray-400">Heading</span>
                        <input type="text" name="slide_heading" 
                               class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                               value="<?php echo htmlspecialchars($editRow['slide_heading'] ?? ''); ?>">
                    </label>
                </div>

                <div>
                    <label class="block text-sm mb-1">
                        <span class="text-gray-700 dark:text-gray-400">Text</span>
                        <textarea name="slide_text" rows="3"
                            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                        ><?php echo htmlspecialchars($editRow['slide_text'] ?? ''); ?></textarea>
                    </label>
                </div>

                <div>
                    <label class="block text-sm mb-1">
                        <span class="text-gray-700 dark:text-gray-400">Image</span>
                        <?php if(!empty($editRow['slide_image'])): ?>
                            <div class="mb-2">
                                <img src="../img/<?php echo htmlspecialchars($editRow['slide_image']); ?>" 
                                     alt="Current slide" class="h-20 w-auto object-cover rounded">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="slide_image" 
                               class="block w-full text-sm text-gray-500
                                      file:mr-4 file:py-2 file:px-4
                                      file:rounded-md file:border-0
                                      file:text-sm file:font-semibold
                                      file:bg-purple-50 file:text-purple-700
                                      hover:file:bg-purple-100">
                        <p class="mt-1 text-xs text-gray-500">Leave empty to keep current image</p>
                    </label>
                </div>

                <div class="flex space-x-2">
                    <button type="submit" name="save_slide"
                            class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple">
                        Update Slide
                    </button>
                    <a href="slider.php" 
                       class="px-4 py-2 text-sm font-medium leading-5 text-gray-700 transition-colors duration-150 bg-gray-100 border border-transparent rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Add New Slide Form -->
    <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
        <div class="px-4 py-3 border-b dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">
                Add New Slide
            </h3>
        </div>
        <div class="p-4">
            <form method="post" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label class="block text-sm mb-1">
                        <span class="text-gray-700 dark:text-gray-400">Name</span>
                        <input type="text" name="slide_name" 
                               class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                               required>
                    </label>
                </div>

                <div>
                    <label class="block text-sm mb-1">
                        <span class="text-gray-700 dark:text-gray-400">Heading</span>
                        <input type="text" name="slide_heading" 
                               class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input">
                    </label>
                </div>

                <div>
                    <label class="block text-sm mb-1">
                        <span class="text-gray-700 dark:text-gray-400">Text</span>
                        <textarea name="slide_text" rows="3"
                            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                        ></textarea>
                    </label>
                </div>

                <div>
                    <label class="block text-sm mb-1">
                        <span class="text-gray-700 dark:text-gray-400">Image</span>
                        <input type="file" name="slide_image" 
                               class="block w-full text-sm text-gray-500
                                      file:mr-4 file:py-2 file:px-4
                                      file:rounded-md file:border-0
                                      file:text-sm file:font-semibold
                                      file:bg-purple-50 file:text-purple-700
                                      hover:file:bg-purple-100"
                               required>
                    </label>
                </div>

                <div>
                    <button type="submit" name="add_slide"
                            class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple">
                        Add Slide
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Slides List -->
    <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs">
        <div class="w-full overflow-x-auto">
            <table class="w-full whitespace-no-wrap">
                <thead>
                    <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800">
                        <th class="px-4 py-3">Image</th>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Heading</th>
                        <th class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
                    <?php while($row = mysqli_fetch_assoc($rows)): ?>
                    <tr class="text-gray-700 dark:text-gray-400">
                        <td class="px-4 py-3">
                            <div class="flex items-center text-sm">
                                <div class="relative w-16 h-10 mr-3 rounded-md overflow-hidden">
                                    <img class="object-cover w-full h-full" 
                                         src="../img/<?php echo htmlspecialchars($row['slide_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($row['slide_name']); ?>">
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($row['slide_name']); ?></td>
                        <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($row['slide_heading'] ?? '-'); ?></td>
                        <td class="px-4 py-3">
                            <div class="flex items-center space-x-2">
                                <a href="?edit=<?php echo $row['slide_id']; ?>" 
                                   class="flex items-center justify-between px-2 py-1 text-sm font-medium leading-5 text-purple-600 rounded-lg dark:text-gray-400 focus:outline-none focus:shadow-outline-gray"
                                   aria-label="Edit">
                                    <svg class="w-5 h-5" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"></path>
                                    </svg>
                                </a>
                                <a href="?del=<?php echo $row['slide_id']; ?>" 
                                   onclick="return confirm('Are you sure you want to delete this slide?');"
                                   class="flex items-center justify-between px-2 py-1 text-sm font-medium leading-5 text-red-600 rounded-lg dark:text-gray-400 focus:outline-none focus:shadow-outline-gray"
                                   aria-label="Delete">
                                    <svg class="w-5 h-5" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                    </svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__.'/includes/admin_footer.php'; ?>

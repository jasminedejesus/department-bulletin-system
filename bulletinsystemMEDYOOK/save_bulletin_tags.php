<?php
require_once("connections.php");

function saveBulletinTags($bulletin_id, $tags, $connections) {
    try {
        // First, delete any existing tags for this bulletin
        $delete_query = "UPDATE tags_tbl SET bulletin_id = NULL WHERE bulletin_id = ?";
        $delete_stmt = mysqli_prepare($connections, $delete_query);
        
        if (!$delete_stmt) {
            return "Failed to prepare delete statement: " . mysqli_error($connections);
        }
        
        mysqli_stmt_bind_param($delete_stmt, "i", $bulletin_id);
        
        if (!mysqli_stmt_execute($delete_stmt)) {
            $error = "Failed to delete existing tags: " . mysqli_stmt_error($delete_stmt);
            mysqli_stmt_close($delete_stmt);
            return $error;
        }
        
        mysqli_stmt_close($delete_stmt);

        // If no tags, just return
        if (empty($tags)) {
            return true;
        }

        // Split tags string into array and trim each tag
        $tag_array = array_map('trim', explode(',', $tags));
        
        // Get department_id for this bulletin
        $dept_query = "SELECT department_id FROM bulletins_tbl WHERE bulletin_id = ?";
        $dept_stmt = mysqli_prepare($connections, $dept_query);
        
        if (!$dept_stmt) {
            return "Failed to prepare department query: " . mysqli_error($connections);
        }
        
        mysqli_stmt_bind_param($dept_stmt, "i", $bulletin_id);
        
        if (!mysqli_stmt_execute($dept_stmt)) {
            $error = "Failed to get department ID: " . mysqli_stmt_error($dept_stmt);
            mysqli_stmt_close($dept_stmt);
            return $error;
        }
        
        $dept_result = mysqli_stmt_get_result($dept_stmt);
        $dept_row = mysqli_fetch_assoc($dept_result);
        
        if (!$dept_row) {
            mysqli_stmt_close($dept_stmt);
            return "Bulletin not found or department not set";
        }
        
        $department_id = $dept_row['department_id'];
        mysqli_stmt_close($dept_stmt);

        // For each tag
        foreach ($tag_array as $tag_name) {
            if (empty($tag_name)) continue;

            // First try to update existing tag
            $update_query = "UPDATE tags_tbl SET bulletin_id = ? WHERE tag_name = ? AND department_id = ?";
            $update_stmt = mysqli_prepare($connections, $update_query);
            
            if (!$update_stmt) {
                return "Failed to prepare update statement: " . mysqli_error($connections);
            }
            
            mysqli_stmt_bind_param($update_stmt, "isi", $bulletin_id, $tag_name, $department_id);
            
            if (!mysqli_stmt_execute($update_stmt)) {
                $error = "Failed to update tag: " . mysqli_stmt_error($update_stmt);
                mysqli_stmt_close($update_stmt);
                return $error;
            }
            
            // If no rows were updated, insert new tag
            if (mysqli_affected_rows($connections) === 0) {
                $insert_query = "INSERT INTO tags_tbl (tag_name, department_id, bulletin_id) VALUES (?, ?, ?)";
                $insert_stmt = mysqli_prepare($connections, $insert_query);
                
                if (!$insert_stmt) {
                    mysqli_stmt_close($update_stmt);
                    return "Failed to prepare insert statement: " . mysqli_error($connections);
                }
                
                mysqli_stmt_bind_param($insert_stmt, "sii", $tag_name, $department_id, $bulletin_id);
                
                if (!mysqli_stmt_execute($insert_stmt)) {
                    $error = "Failed to insert tag: " . mysqli_stmt_error($insert_stmt);
                    mysqli_stmt_close($insert_stmt);
                    mysqli_stmt_close($update_stmt);
                    return $error;
                }
                
                mysqli_stmt_close($insert_stmt);
            }
            
            mysqli_stmt_close($update_stmt);
        }

        return true;
        
    } catch (Exception $e) {
        return "Error processing tags: " . $e->getMessage();
    }
}
?> 
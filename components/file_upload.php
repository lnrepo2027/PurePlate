<?php
// File upload (Day 8 / Day 10), adapted for recipe pictures

function fileUpload($picture)
{
    if ($picture["error"] == 4) { // no file was chosen
        $pictureName = "default.jpg";
        $message = "No picture has been chosen, so a default picture is used.";
    } else {
        $checkIfImage = getimagesize($picture["tmp_name"]); // is it really an image?
        $message = $checkIfImage ? "Ok" : "Not an image";

        $ext = strtolower(pathinfo($picture["name"], PATHINFO_EXTENSION)); // file extension

        // only JPG, PNG or WebP (like in our wireframe)
        if ($message == "Ok" && $ext != "jpg" && $ext != "jpeg" && $ext != "png" && $ext != "webp") {
            $message = "Only JPG, PNG or WebP pictures are allowed.";
        }

        // not bigger than 5 MB
        if ($message == "Ok" && $picture["size"] > 5000000) {
            $message = "The picture is too big (maximum 5 MB).";
        }

        if ($message == "Ok") {
            $pictureName = uniqid("") . "." . $ext; // new unique name
            $destination = "images/recipes/{$pictureName}"; // where the file will be saved
            move_uploaded_file($picture["tmp_name"], $destination);
        } else {
            $pictureName = "";
        }
    }

    return [$pictureName, $message]; // the name of the picture and the message
}

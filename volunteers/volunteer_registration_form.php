<!DOCTYPE html>
<html lang="en">
<head>
    <title>Volunteer Registration</title>
</head>
<body>
<h2>Volunteer Registration Form</h2>
<form method="POST" enctype="multipart/form-data">
    <label>Full Name:</label><br>
    <input type="text" name="full_name" required><br><br>

    <label>Email:</label><br>
    <input type="email" name="email" required><br><br>

    <label>Phone:</label><br>
    <input type="number" name="phone" required><br><br>

    <label>Skills:</label><br>
    <textarea name="skills" required></textarea><br><br>

    <label>Profile Picture:</label><br>
    <input type="file" name="profile_picture" accept="image/*" required><br><br>

    <input type="submit" value="Register">
</form>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Organisation Registration</title>
</head>
<body>
<h2>Organisation Registration Form</h2>
<form method="POST" enctype="multipart/form-data">
    <label>Organisation Name:</label><br>
    <input type="text" name="organisation_name" required><br><br>

    <label>Contact Person Full Name:</label><br>
    <input type="text" name="contact_person_full_name" required><br><br>

    <label>Email:</label><br>
    <input type="email" name="email" required><br><br>

    <label>Phone:</label><br>
    <input type="number" name="phone" required><br><br>

    <input type="submit" value="Register">
</form>
</body>
</html>

<!--
    This is the organisation registration form.
    Not sure if we still need this?
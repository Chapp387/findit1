<?php
// FindIt - when the project folder itself is opened (e.g. http://localhost/findit/ on XAMPP),
// send the visitor to the real web root: the public/ folder.
header('Location: public/');
exit;

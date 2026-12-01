<?php
    // Allows autoversioning of css and js files

    /**
     *  Given a file, i.e. /css/base.css, appends the file's mtime as a query
     *  string, i.e. /css/base.css?v=1221534296, so browsers fetch the file again
     *  after it changes. A query string needs no server rewrite rules.
     *
     *  @param $file  The file to be loaded.  Must be an absolute path (i.e.
     *                starting with slash).
     */
    function auto_version($file)
    {
      if(strpos($file, '/') !== 0 || !file_exists($_SERVER['DOCUMENT_ROOT'] . $file))
      return $file;

      return $file . '?v=' . filemtime($_SERVER['DOCUMENT_ROOT'] . $file);
    }
?>

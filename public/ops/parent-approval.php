<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
fwrite(STDERR,"Parent-consent signup has been discontinued. Bit Pals signup is 13+. No invitation was created or sent.\n");exit(1);

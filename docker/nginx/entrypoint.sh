#!/bin/sh
# =============================================================================
#  DormPay - nginx: make /storage work before the server starts
# =============================================================================
#  Uploaded files live in storage/app/public, which is a volume shared with the
#  app container. public/storage is the *relative* symlink that exposes them at
#  /storage/..., so the same path resolves here as well - this script only makes
#  sure that link survived being copied into the image.
#
#  The official nginx image runs every executable /docker-entrypoint.d/*.sh
#  before it starts nginx, which is why this file lives there instead of in an
#  ENTRYPOINT of its own.
# =============================================================================
set -e

link=/var/www/html/public/storage

# A regular file or a real directory here would shadow the uploads - only a
# symlink is correct. (This is image content: the checkout is never mounted
# into this container.)
if [ ! -L "$link" ]; then
    rm -rf "$link"
    ln -sfn ../storage/app/public "$link"
fi

# The target comes from the shared volume and may be empty on a fresh machine;
# uploads simply 404 until the app has written something.
mkdir -p /var/www/html/storage/app/public 2>/dev/null || true

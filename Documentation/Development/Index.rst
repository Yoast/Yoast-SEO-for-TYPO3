.. include:: /Includes.rst.txt


.. _development:

===========
Development
===========

Local environment with DDEV
===========================

In this repository we added a DDEV setup so you can easily test your
contributions in all the TYPO3 versions the extension should work with.

First of all, make sure you have installed DDEV and Docker. See the
`DDEV documentation <https://ddev.readthedocs.io/en/stable/#installation>`__
how to do that. After you have installed DDEV, run the following command in the
root of this repository.

.. code-block:: bash

   ddev start

Install one or all TYPO3 versions. Each install is a fresh, ready-to-use setup:

.. code-block:: bash

   ddev install-all
   ddev install-v12   # or install-v13, install-v14

An install wipes and recreates that version's files and database, and stops
with an error if a smoke check of the frontend fails.

Instances
---------

- https://v12.yoast-seo.ddev.site
- https://v13.yoast-seo.ddev.site
- https://v14.yoast-seo.ddev.site

Login
-----

:admin: Password:joh316 (admin)
:editor: Password:joh316 (mounts "Green tea" and "Storage", member of "Draft")

What is installed
-----------------

-  TYPO3 with workspaces, dashboard, redirects, info, lowlevel and the
   Yoast SEO dashboard preset
-  The test sitepackage (:file:`Build/extensions/sitepackage`) with news,
   a "minimal" record (registered via ``RecordUtility``) and a "manual" record
   (TCA configured by hand)
-  Demo content from
   :file:`Build/extensions/sitepackage/Resources/Private/Data/demo.sql`:
   pages that score well and badly, a cornerstone page, related keyphrases, a
   page without description, an orphaned page, nested search markers, news and
   record detail pages
-  Languages English (default), Dutch (``/nl/``) and German (``/de/``)
-  Workspace "Draft" with pending changes: modified, new and deleted pages,
   modified content and a modified record

After installing, open :guilabel:`Yoast SEO > Crawler` in the LIVE workspace
and index the site. Linking suggestions and the overviews need that analysis
data.

Reset setup
-----------

Running an install again resets that version. To start from scratch, for
example after a database version change in :file:`.ddev/config.yaml`:

.. code-block:: bash

   ddev delete -O
   rm -rf .Build/v12 .Build/v13 .Build/v14
   ddev start
   ddev install-all

If you change the code, you can directly see the changes in all the
installations of your DDEV setup.

Thanks to Armin Vieweg for this
`example DDEV setup <https://github.com/a-r-m-i-n/ddev-for-typo3-extensions>`__
for TYPO3 extensions.

.. toctree::
   :maxdepth: 5
   :titlesonly:

   TypeScript/Index
   Resources/Index
   WebComponents/Index

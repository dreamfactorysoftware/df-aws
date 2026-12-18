# df-aws
AWS package containing AWS components for the DreamFactory(tm) core.


## Turning off all scripting

With `DF_SCRIPTING_DISABLE=all` (or `true`, `1`, `yes`, `on`), Redshift connection values (host, port, database and SSL
mode) may not contain a space, `;`, a single quote or a backslash. This is checked when the configuration is saved and
when the service connects, and answers 503. With the setting unset, or naming only some engines, Redshift services work
as before.

## Overview

DreamFactory is a secure, self-hosted enterprise data access platform that provides governed API access to any data source, connecting enterprise applications and on-prem LLMs with role-based access and identity passthrough.

# ALFRED release history

Every value ever published for the US economic release series that
[Clometrix](https://www.clometrix.com) measures, and a few more, from the
St. Louis Fed's [ALFRED](https://alfred.stlouisfed.org/) archive (ArchivaL
Federal Reserve Economic Data): each first print, every revision after it,
and every day each series was released. Exported on 30 November 2026.

Agencies revise their figures for months and years. Markets react to the
first print, the figure published that morning, so the first print is what a
study of market reactions needs, and what today's FRED no longer shows.

## What is here

One folder a series, each with four files:

| File | What |
|---|---|
| `meta.json` | The series as FRED describes it: title, units, frequency, seasonal adjustment, notes. |
| `release-dates.csv` | Every vintage date: each day a new figure or a revision of the series came out. |
| `all-vintages.csv.gz` | Every value the series has had: `date` (the period the figure is for), `value`, and `realtime_start` to `realtime_end`, the days it was the current figure. `9999-12-31` means still current. `.` means no figure. |
| `first-print.csv` | Each period's first published value and the day it came out: `date`, `first_value`, `published`. |

`ExportAlfred.php` is the command that made it (Clometrix's
`alfred:export`), kept here so the method can be read.

## Read with care

- **A first print is only as old as the archive.** ALFRED's record of a
  series starts on its first vintage date ("Archive from" below). For
  periods before that, `first-print.csv` gives the value as it stood in
  ALFRED's first snapshot, already revised, with that snapshot's date in
  `published`. Only rows whose `published` date falls after the archive's
  start are true first prints.
- **Units and rounding are FRED's**, which can differ from an agency's press
  release: FRED's CPI is an index level, so the monthly change the Bureau of
  Labor Statistics headlines has to be computed from two levels within the
  same vintage.
- **The target range** (`DFEDTARU`, `DFEDTARL`) is daily and almost never
  revised: its thousands of vintage dates are mostly the same values carried
  forward. It starts on 16 December 2008, when the Fed moved from a single
  target to a range.

## The series

| Series | What | Units | Freq. | Adj. | Data from | Archive from | Releases |
|---|---|---|---|---|---|---|---|
| `A191RL1Q225SBEA` | Real Gross Domestic Product | % Chg. from Preceding Period | Q | SAAR | 1947-04-01 | 2014-09-26 | 129 |
| `ADPMNUSNERSA` | Total Nonfarm Private Payroll Employment | Persons | M | SA | 2010-01-01 | 2022-08-31 | 51 |
| `ADXTNO` | Manufacturers' New Orders: Durable Goods Excluding Transportation | Mil. of $ | M | SA | 1992-02-01 | 2011-06-24 | 380 |
| `BOPGSTB` | Trade Balance: Goods and Services, Balance of Payments Basis | Mil. of $ | M | SA | 1992-01-01 | 1997-01-17 | 359 |
| `BOPTEXP` | Exports of Goods and Services, Balance of Payments Basis | Mil. of $ | M | SA | 1992-01-01 | 2010-04-13 | 199 |
| `BOPTIMP` | Imports of Goods and Services: Balance of Payments Basis | Mil. of $ | M | SA | 1992-01-01 | 2010-04-13 | 199 |
| `CCSA` | Continued Claims (Insured Unemployment) | Number | W | SA | 1967-01-07 | 2009-09-10 | 889 |
| `CPIAUCSL` | Consumer Price Index for All Urban Consumers: All Items in U.S. City Average | Index 1982-1984=100 | M | SA | 1947-01-01 | 1972-07-21 | 671 |
| `CPILFENS` | Consumer Price Index for All Urban Consumers: All Items Less Food and Energy in U.S. City Average | Index 1982-1984=100 | M | NSA | 1957-01-01 | 1996-12-12 | 360 |
| `CPILFESL` | Consumer Price Index for All Urban Consumers: All Items Less Food and Energy in U.S. City Average | Index 1982-1984=100 | M | SA | 1957-01-01 | 1996-12-12 | 378 |
| `DFEDTARL` | Federal Funds Target Range - Lower Limit | % | D | NSA | 2008-12-16 | 2008-12-17 | 5,182 |
| `DFEDTARU` | Federal Funds Target Range - Upper Limit | % | D | NSA | 2008-12-16 | 2014-04-03 | 3,855 |
| `DGORDER` | Manufacturers' New Orders: Durable Goods | Mil. of $ | M | SA | 1992-02-01 | 1999-08-04 | 674 |
| `DPCCRGM1M225SBEA` | Prices for Personal Consumption Expenditures: Chained Price Index: PCE excluding food and energy | % Chg. from Preceding Period | M | SA | 1959-02-01 | 2016-06-29 | 124 |
| `DPCERGM1M225SBEA` | Prices for Personal Consumption Expenditures: Chained Price Index | % Chg. from Preceding Period | M | SA | 1959-02-01 | 2016-06-29 | 124 |
| `HOUST` | New Privately-Owned Housing Units Started: Total Units | Thous. of Units | M | SAAR | 1959-01-01 | 1960-07-21 | 792 |
| `ICSA` | Initial Claims | Number | W | SA | 1967-01-07 | 2009-05-28 | 908 |
| `INDPRO` | Industrial Production: Total Index | Index 2017=100 | M | SA | 1919-01-01 | 1927-01-26 | 1,226 |
| `IQ` | Export Price Index (End Use): All Commodities | Index 2000=100 | M | NSA | 1983-09-01 | 2010-03-16 | 200 |
| `IR` | Import Price Index (End Use): All Commodities | Index 2000=100 | M | NSA | 1982-09-01 | 2010-03-16 | 200 |
| `JTSJOL` | Job Openings: Total Nonfarm | Level in Thous. | M | SA | 2000-12-01 | 2010-08-11 | 195 |
| `M2SL` | M2 | Bil. of $ | M | SA | 1959-01-01 | 1980-02-08 | 1,933 |
| `NPPTTL` | Total Nonfarm Private Payroll Employment (DISCONTINUED) | Thous. | M | SA | 2002-04-01 | 2011-02-02 | 138 |
| `PAYEMS` | All Employees, Total Nonfarm | Thous. of Persons | M | SA | 1939-01-01 | 1955-05-06 | 861 |
| `PI` | Personal Income | Bil. of $ | M | SAAR | 1959-01-01 | 1966-01-18 | 733 |
| `PPIFES` | Producer Price Index by Commodity: Final Demand: Final Demand Less Foods and Energy | Index Apr 2010=100 | M | SA | 2010-04-01 | 2014-02-19 | 159 |
| `PPIFIS` | Producer Price Index by Commodity: Final Demand | Index Nov 2009=100 | M | SA | 2009-11-01 | 2014-02-19 | 159 |
| `RSAFS` | Advance Retail Sales: Retail Trade and Food Services | Mil. of $ | M | SA | 1992-01-01 | 2001-06-13 | 327 |
| `RSFSXMV` | Advance Retail Sales: Retail Trade and Food Services, Excluding Motor Vehicle and Parts Dealers | Mil. of $ | M | SA | 1992-01-01 | 2001-06-13 | 327 |
| `UMCSENT` | University of Michigan: Consumer Sentiment | Index 1966:Q1=100 | M | NSA | 1952-11-01 | 1998-07-31 | 339 |
| `UNRATE` | Unemployment Rate | % | M | SA | 1948-01-01 | 1960-03-15 | 801 |
| `USPRIV` | All Employees, Total Private | Thous. of Persons | M | SA | 1939-01-01 | 1971-09-03 | 665 |

## Source and licence

Data from the Federal Reserve Bank of St. Louis, ALFRED, retrieved through
the FRED API. FRED's terms ask that it be cited as the source; the original
copyright of each series stays with its agency (most US government data is
in the public domain; ADP's employment figures are ADP's).

"""Spouštěč doplňkového stažení receptů (workflow Crawl, script=crawl_recipes_extra.py)."""
import os, sys
sys.path.insert(0, os.path.dirname(__file__))
os.environ["MODE"] = "extra"
import crawl_recipes
crawl_recipes.DELAY = float(sys.argv[1]) if len(sys.argv) > 1 else 0.5
crawl_recipes.extra()

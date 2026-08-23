import unittest

from scrape.providers import DisabledProvider, source_key


class ProviderBoundaryTests(unittest.TestCase):
    def test_source_keys_are_stable_and_url_safe(self):
        self.assertEqual(source_key("AutoScout24 Europe"), "autoscout24-europe")

    def test_unconfigured_provider_is_safe_and_empty(self):
        provider = DisabledProvider("mobile.de")
        self.assertFalse(provider.status().enabled)
        self.assertEqual(tuple(provider.discover(country="CZ")), ())


if __name__ == "__main__":
    unittest.main()
